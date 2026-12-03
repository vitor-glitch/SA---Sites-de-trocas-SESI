<?php
/** Chat entre alunos: lista de conversas, mensagens, envio e atualização automática. */
class ChatController
{
    private PDO $pdo;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    private function isParticipant(int $conversationId, int $userId): bool
    {
        $s = $this->pdo->prepare('SELECT 1 FROM conversation_participants WHERE conversation_id=? AND user_id=?');
        $s->execute([$conversationId, $userId]);
        return (bool)$s->fetchColumn();
    }

    private function markRead(int $conversationId, int $userId): void
    {
        $this->pdo->prepare('UPDATE conversation_participants SET last_read_at=NOW() WHERE conversation_id=? AND user_id=?')->execute([$conversationId, $userId]);
    }

    /** Mensagens da conversa (opcionalmente só as com id maior que $afterId). */
    private function messages(int $conversationId, int $afterId = 0): array
    {
        $m = $this->pdo->prepare('SELECT m.id, m.sender_id, m.body, m.created_at, u.public_name FROM messages m JOIN users u ON u.id=m.sender_id
            WHERE m.conversation_id=? AND m.id>? AND m.deleted_for_everyone_at IS NULL ORDER BY m.id');
        $m->execute([$conversationId, $afterId]);
        return $m->fetchAll();
    }

    public function index()
    {
        if (is_staff()) {
            if (auth_user()['role'] === 'admin') redirect('?route=admin/conversations');
            require_student();
        }
        $u = (int)auth_user()['id'];
        $activeId = (int)($_GET['id'] ?? 0);
        $messages = [];
        if ($activeId && $this->isParticipant($activeId, $u)) {
            $messages = $this->messages($activeId);
            $this->markRead($activeId, $u);
        } else {
            $activeId = 0;
        }

        $s = $this->pdo->prepare('SELECT c.*, u.public_name, u.id other_id,
              (SELECT COUNT(*) FROM messages m WHERE m.conversation_id=c.id AND m.sender_id<>? AND m.deleted_for_everyone_at IS NULL
                 AND m.created_at > COALESCE(me.last_read_at, "1970-01-01")) unread
            FROM conversations c
            JOIN conversation_participants p ON p.conversation_id=c.id
            JOIN conversation_participants me ON me.conversation_id=c.id AND me.user_id=?
            JOIN users u ON u.id=p.user_id AND u.id<>?
            ORDER BY c.updated_at DESC');
        $s->execute([$u, $u, $u]);
        $conversations = $s->fetchAll();

        $activeSwap = null;
        foreach ($conversations as $cv) {
            if ((int)$cv['id'] === $activeId && $cv['swap_id']) {
                $sw = $this->pdo->prepare('SELECT id,title,status FROM swaps WHERE id=? AND status<>"removed"');
                $sw->execute([$cv['swap_id']]);
                $activeSwap = $sw->fetch() ?: null;
            }
        }
        view('chat/index', ['title' => 'Mensagens', 'conversations' => $conversations, 'activeId' => $activeId, 'messages' => $messages, 'activeSwap' => $activeSwap]);
    }

    /** Usado pela página do chat a cada poucos segundos: devolve só as mensagens novas (JSON). */
    public function poll()
    {
        $me = require_student();
        $cid = (int)($_GET['id'] ?? 0);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if (!$this->isParticipant($cid, (int)$me['id'])) { http_response_code(403); echo '{"messages":[]}'; return; }
        $out = [];
        foreach ($this->messages($cid, (int)($_GET['after'] ?? 0)) as $m) {
            $out[] = ['id' => (int)$m['id'], 'name' => $m['public_name'], 'time' => $m['created_at'], 'body' => $m['body'], 'mine' => (int)$m['sender_id'] === (int)$me['id']];
        }
        if ($out) $this->markRead($cid, (int)$me['id']);
        echo json_encode(['messages' => $out], JSON_UNESCAPED_UNICODE);
    }

    public function start()
    {
        require_student();
        csrf_validate();
        $me = (int)auth_user()['id'];
        $other = (int)($_POST['user_id'] ?? 0);
        $swap = (int)($_POST['swap_id'] ?? 0);
        if ($me === $other || $other < 1) return;
        $role = $this->pdo->prepare('SELECT role FROM users WHERE id=?');
        $role->execute([$other]);
        if (in_array($role->fetchColumn(), ['admin', 'director'], true)) {
            $_SESSION['flash_error'] = 'Não é possível conversar com a equipe da escola pelo chat de trocas.';
            redirect(back_url());
        }
        $b = $this->pdo->prepare('SELECT 1 FROM user_blocks WHERE (blocker_id=? AND blocked_id=?) OR (blocker_id=? AND blocked_id=?)');
        $b->execute([$me, $other, $other, $me]);
        if ($b->fetchColumn()) { http_response_code(403); exit('Não é possível iniciar esta conversa.'); }

        $q = $this->pdo->prepare('SELECT c.id FROM conversations c JOIN conversation_participants a ON a.conversation_id=c.id AND a.user_id=? JOIN conversation_participants b ON b.conversation_id=c.id AND b.user_id=? LIMIT 1');
        $q->execute([$me, $other]);
        $id = (int)$q->fetchColumn();
        if (!$id) {
            $this->pdo->beginTransaction();
            try {
                $this->pdo->prepare('INSERT INTO conversations(swap_id) VALUES(?)')->execute([$swap ?: null]);
                $id = (int)$this->pdo->lastInsertId();
                $p = $this->pdo->prepare('INSERT INTO conversation_participants(conversation_id,user_id) VALUES(?,?)');
                $p->execute([$id, $me]);
                $p->execute([$id, $other]);
                $this->pdo->commit();
            } catch (Throwable $e) {
                $this->pdo->rollBack();
                throw $e;
            }
        }
        redirect('?route=chat&id=' . $id);
    }

    public function send()
    {
        require_student();
        csrf_validate();
        $me = (int)auth_user()['id'];
        $cid = (int)($_POST['conversation_id'] ?? 0);
        $body = trim($_POST['body'] ?? '');
        if (!$this->isParticipant($cid, $me)) exit('Acesso negado.');
        if ($body === '') redirect('?route=chat&id=' . $cid);

        $other = $this->pdo->prepare('SELECT user_id FROM conversation_participants WHERE conversation_id=? AND user_id<>?');
        $other->execute([$cid, $me]);
        $oid = (int)$other->fetchColumn();
        $b = $this->pdo->prepare('SELECT 1 FROM user_blocks WHERE (blocker_id=? AND blocked_id=?) OR (blocker_id=? AND blocked_id=?)');
        $b->execute([$me, $oid, $oid, $me]);
        if ($b->fetchColumn()) exit('Usuário bloqueado.');

        $this->pdo->prepare('INSERT INTO messages(conversation_id,sender_id,body) VALUES(?,?,?)')->execute([$cid, $me, $body]);
        $this->pdo->prepare('UPDATE conversations SET updated_at=NOW() WHERE id=?')->execute([$cid]);
        $this->markRead($cid, $me);
        redirect('?route=chat&id=' . $cid);
    }
}
