<?php
class AdminController
{
    private PDO $pdo;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function index()
    {
        require_role(['admin']);
        $count = fn(string $sql) => (int)$this->pdo->query($sql)->fetchColumn();
        $stats = [
            'students' => $count("SELECT COUNT(*) FROM users WHERE role='student'"),
            'active' => $count("SELECT COUNT(*) FROM users WHERE status='active'"),
            'pending' => $count("SELECT COUNT(*) FROM users WHERE status='pending'"),
            'swaps' => $count("SELECT COUNT(*) FROM swaps WHERE status='active'"),
            'completed' => $count("SELECT COUNT(*) FROM swaps WHERE status='completed'"),
            'lost' => $count("SELECT COUNT(*) FROM lost_found WHERE status='available'"),
            'messages' => $count('SELECT COUNT(*) FROM messages'),
            'reports' => $count('SELECT COUNT(*) FROM reports'),
        ];

        $q = trim($_GET['q'] ?? '');
        $sql = 'SELECT id,email,full_name,role,status,created_at FROM users';
        $params = [];
        if ($q !== '') {
            $sql .= ' WHERE email LIKE ? OR full_name LIKE ?';
            $params = ['%' . $q . '%', '%' . $q . '%'];
        }
        $sql .= " ORDER BY status='pending' DESC, created_at DESC LIMIT 50";
        $s = $this->pdo->prepare($sql);
        $s->execute($params);

        $swaps = $this->pdo->query("SELECT s.id,s.title,s.created_at,u.full_name FROM swaps s JOIN users u ON u.id=s.user_id WHERE s.status='active' ORDER BY s.created_at DESC LIMIT 30")->fetchAll();
        $tickets = $this->pdo->query('SELECT * FROM support_tickets ORDER BY created_at DESC LIMIT 20')->fetchAll();
        $resetCode = $_SESSION['admin_reset_code'] ?? null;
        unset($_SESSION['admin_reset_code']);

        view('admin/index', [
            'title' => 'Painel administrativo', 'stats' => $stats, 'tickets' => $tickets,
            'users' => $s->fetchAll(), 'q' => $q, 'swaps' => $swaps, 'resetCode' => $resetCode,
        ]);
    }

    private function targetUser(): array
    {
        $s = $this->pdo->prepare('SELECT id,email,full_name,role FROM users WHERE id=?');
        $s->execute([(int)($_POST['user_id'] ?? 0)]);
        $user = $s->fetch();
        if (!$user) { http_response_code(404); exit('Usuário não encontrado.'); }
        return $user;
    }

    private function audit(string $action, int $targetId, string $justification = ''): void
    {
        $s = $this->pdo->prepare("INSERT INTO admin_audit_logs(admin_id,action,target_type,target_id,justification,ip_address) VALUES(?,?,'user',?,?,?)");
        $s->execute([auth_user()['id'], $action, $targetId, $justification, AccountSecurity::ip()]);
    }

    public function setStatus()
    {
        require_role(['admin']);
        csrf_validate();
        $user = $this->targetUser();
        $status = $_POST['status'] ?? '';
        if (!in_array($status, ['active', 'suspended'], true) || (int)$user['id'] === (int)auth_user()['id']) {
            redirect('?route=admin');
        }
        $this->pdo->prepare('UPDATE users SET status=? WHERE id=?')->execute([$status, $user['id']]);
        $this->audit('user_' . $status, (int)$user['id']);
        $_SESSION['flash'] = $user['email'] . ($status === 'active' ? ' ativado.' : ' suspenso.');
        redirect('?route=admin');
    }

    /** Gera um código temporário (24h) para o aluno que perdeu o código de recuperação. */
    public function resetCode()
    {
        require_role(['admin']);
        csrf_validate();
        $user = $this->targetUser();
        $code = (new AccountSecurity($this->pdo))->newAdminResetCode((int)$user['id']);
        $this->audit('password_reset_code', (int)$user['id'], 'Código temporário gerado pelo painel');
        $_SESSION['admin_reset_code'] = ['email' => $user['email'], 'code' => $code];
        redirect('?route=admin');
    }

    /** Define se a conta é de aluno ou da direção. */
    public function setRole()
    {
        require_role(['admin']);
        csrf_validate();
        $user = $this->targetUser();
        $role = $_POST['role'] ?? '';
        if (!in_array($role, ['student', 'director'], true) || $user['role'] === 'admin') redirect('?route=admin');
        $this->pdo->prepare('UPDATE users SET role=? WHERE id=?')->execute([$role, $user['id']]);
        $this->audit('user_role_' . $role, (int)$user['id']);
        $_SESSION['flash'] = $user['email'] . ($role === 'director' ? ' agora é da direção.' : ' agora é aluno.');
        redirect('?route=admin');
    }
}
