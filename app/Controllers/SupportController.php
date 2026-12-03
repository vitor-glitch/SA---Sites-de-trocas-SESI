<?php
/** Suporte: o usuário abre chamados, acompanha o status e conversa com o administrador. */
class SupportController
{
    public const CATEGORIES = ['Problemas técnicos', 'Dificuldades de login', 'Problemas ao publicar', 'Erro no chat', 'Denúncia', 'Achados e perdidos', 'Outro'];
    public const STATUS = ['open' => 'Aberto', 'in_review' => 'Em análise', 'resolved' => 'Resolvido', 'closed' => 'Fechado'];

    private PDO $pdo;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    /** Busca o chamado com as respostas (null se não existir). */
    public static function ticket(PDO $pdo, int $id): ?array
    {
        $s = $pdo->prepare('SELECT t.*, u.full_name, u.email, u.role FROM support_tickets t JOIN users u ON u.id=t.user_id WHERE t.id=?');
        $s->execute([$id]);
        $ticket = $s->fetch();
        if (!$ticket) return null;
        $r = $pdo->prepare('SELECT r.*, u.full_name, u.role FROM support_responses r JOIN users u ON u.id=r.responder_id WHERE r.ticket_id=? ORDER BY r.created_at, r.id');
        $r->execute([$id]);
        $ticket['responses'] = $r->fetchAll();
        return $ticket;
    }

    public function index(array $extra = [])
    {
        $me = require_auth();
        if ($me['role'] === 'admin') redirect('?route=admin/support');

        $s = $this->pdo->prepare("SELECT t.*,
              (SELECT r.responder_id FROM support_responses r WHERE r.ticket_id=t.id ORDER BY r.created_at DESC, r.id DESC LIMIT 1) last_responder
            FROM support_tickets t WHERE t.user_id=? ORDER BY t.updated_at DESC");
        $s->execute([$me['id']]);

        $current = null;
        $id = (int)($_GET['id'] ?? 0);
        if ($id) {
            $current = self::ticket($this->pdo, $id);
            if (!$current || (int)$current['user_id'] !== (int)$me['id']) { http_response_code(404); view('errors/404'); return; }
        }
        view('support/index', ['title' => 'Suporte', 'tickets' => $s->fetchAll(), 'current' => $current] + $extra);
    }

    public function store()
    {
        $me = require_auth();
        csrf_validate();
        if ($me['role'] === 'admin') redirect('?route=admin/support');
        $old = [
            'title' => trim($_POST['title'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'category' => trim($_POST['category'] ?? ''),
        ];
        $error = null;
        if (mb_strlen($old['title']) < 3 || mb_strlen($old['title']) > 160) $error = 'O assunto precisa ter entre 3 e 160 caracteres.';
        elseif (!in_array($old['category'], self::CATEGORIES, true)) $error = 'Escolha uma categoria.';
        elseif (mb_strlen($old['description']) < 10) $error = 'Descreva o problema com pelo menos 10 caracteres.';
        if ($error) { $this->index(['error' => $error, 'old' => $old]); return; }

        $this->pdo->prepare('INSERT INTO support_tickets(user_id,title,description,category) VALUES(?,?,?,?)')
            ->execute([$me['id'], $old['title'], $old['description'], $old['category']]);
        $tid = (int)$this->pdo->lastInsertId();
        Notifier::sendToRole($this->pdo, 'admin', 'support', 'Novo chamado de suporte', $me['full_name'] . ': ' . $old['title'], '?route=admin/support/ticket&id=' . $tid);
        $_SESSION['flash'] = 'Chamado aberto. O administrador vai responder por aqui.';
        redirect('?route=support&id=' . $tid);
    }

    /** O próprio usuário responde no chamado (reabre se estava resolvido). */
    public function reply()
    {
        $me = require_auth();
        csrf_validate();
        $id = (int)($_POST['ticket_id'] ?? 0);
        $body = trim($_POST['body'] ?? '');
        $ticket = self::ticket($this->pdo, $id);
        if (!$ticket || (int)$ticket['user_id'] !== (int)$me['id']) { http_response_code(404); view('errors/404'); return; }
        if ($ticket['status'] === 'closed') { $_SESSION['flash_error'] = 'Este chamado foi fechado. Abra um novo se precisar.'; redirect('?route=support&id=' . $id); }
        if (mb_strlen($body) < 2) { $_SESSION['flash_error'] = 'Escreva sua mensagem.'; redirect('?route=support&id=' . $id); }

        $this->pdo->prepare('INSERT INTO support_responses(ticket_id,responder_id,body) VALUES(?,?,?)')->execute([$id, $me['id'], $body]);
        $this->pdo->prepare("UPDATE support_tickets SET status=IF(status='resolved','open',status), updated_at=NOW() WHERE id=?")->execute([$id]);
        Notifier::sendToRole($this->pdo, 'admin', 'support', 'Nova mensagem no chamado #' . $id, $me['full_name'] . ' respondeu em "' . $ticket['title'] . '".', '?route=admin/support/ticket&id=' . $id);
        $_SESSION['flash'] = 'Mensagem enviada.';
        redirect('?route=support&id=' . $id);
    }
}
