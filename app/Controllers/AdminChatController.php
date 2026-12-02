<?php
/**
 * Moderação de conversas pelo administrador.
 * Regra do projeto (docs/SECURITY.md): acesso a conversas privadas exige justificativa
 * e registro em admin_audit_logs. A lista não mostra conteúdo; para ler, o admin informa o motivo.
 */
class AdminChatController
{
    private const GRANT_MINUTES = 30;
    private PDO $pdo;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function index()
    {
        require_role(['admin']);
        $q = trim($_GET['q'] ?? '');
        $sql = "SELECT c.id, c.updated_at, s.title swap_title,
                       GROUP_CONCAT(u.full_name ORDER BY u.full_name SEPARATOR ' • ') participants,
                       (SELECT COUNT(*) FROM messages m WHERE m.conversation_id=c.id) total
                FROM conversations c
                JOIN conversation_participants p ON p.conversation_id=c.id
                JOIN users u ON u.id=p.user_id
                LEFT JOIN swaps s ON s.id=c.swap_id";
        $params = [];
        if ($q !== '') {
            $sql .= ' WHERE c.id IN (SELECT p2.conversation_id FROM conversation_participants p2 JOIN users u2 ON u2.id=p2.user_id WHERE u2.full_name LIKE ? OR u2.email LIKE ?)';
            $params = ['%' . $q . '%', '%' . $q . '%'];
        }
        $sql .= ' GROUP BY c.id, c.updated_at, s.title ORDER BY c.updated_at DESC LIMIT 100';
        $s = $this->pdo->prepare($sql);
        $s->execute($params);
        view('admin/conversations', ['title' => 'Conversas', 'conversations' => $s->fetchAll(), 'q' => $q]);
    }

    /** Registra o motivo e libera a leitura da conversa por alguns minutos. */
    public function open()
    {
        $admin = require_role(['admin']);
        csrf_validate();
        $id = (int)($_POST['conversation_id'] ?? 0);
        $reason = trim($_POST['reason'] ?? '');
        $exists = $this->pdo->prepare('SELECT 1 FROM conversations WHERE id=?');
        $exists->execute([$id]);
        if (!$exists->fetchColumn()) { http_response_code(404); view('errors/404'); exit; }
        if (mb_strlen($reason) < 10) {
            $_SESSION['flash_error'] = 'Descreva o motivo do acesso (pelo menos 10 caracteres).';
            redirect('?route=admin/conversations');
        }
        $this->pdo->prepare("INSERT INTO admin_audit_logs(admin_id,action,target_type,target_id,justification,ip_address) VALUES(?,'conversation_viewed','conversation',?,?,?)")
            ->execute([$admin['id'], $id, mb_substr($reason, 0, 1000), AccountSecurity::ip()]);
        $_SESSION['chat_grants'][$id] = time() + self::GRANT_MINUTES * 60;
        redirect('?route=admin/conversation&id=' . $id);
    }

    public function show()
    {
        require_role(['admin']);
        $id = (int)($_GET['id'] ?? 0);
        if (($_SESSION['chat_grants'][$id] ?? 0) < time()) {
            unset($_SESSION['chat_grants'][$id]);
            $_SESSION['flash_error'] = 'Para ler esta conversa, informe o motivo do acesso.';
            redirect('?route=admin/conversations');
        }
        $p = $this->pdo->prepare('SELECT u.id,u.full_name,u.email FROM conversation_participants cp JOIN users u ON u.id=cp.user_id WHERE cp.conversation_id=?');
        $p->execute([$id]);
        $m = $this->pdo->prepare('SELECT m.*,u.full_name FROM messages m JOIN users u ON u.id=m.sender_id WHERE m.conversation_id=? ORDER BY m.created_at, m.id');
        $m->execute([$id]);
        $log = $this->pdo->prepare("SELECT l.created_at,l.justification,u.full_name FROM admin_audit_logs l JOIN users u ON u.id=l.admin_id WHERE l.action='conversation_viewed' AND l.target_id=? ORDER BY l.created_at DESC LIMIT 10");
        $log->execute([$id]);
        view('admin/conversation', [
            'title' => 'Conversa #' . $id, 'id' => $id, 'participants' => $p->fetchAll(),
            'messages' => $m->fetchAll(), 'accessLog' => $log->fetchAll(),
            'expiresAt' => $_SESSION['chat_grants'][$id],
        ]);
    }
}
