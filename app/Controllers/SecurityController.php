<?php
/** Troca de senha e novo código de recuperação para quem está logado (Configurações). */
class SecurityController
{
    private PDO $pdo;
    private AccountSecurity $security;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->security = new AccountSecurity($pdo);
    }

    private function currentHash(): string
    {
        $s = $this->pdo->prepare('SELECT password_hash FROM users WHERE id=?');
        $s->execute([auth_user()['id']]);
        return (string)$s->fetchColumn();
    }

    public function changePassword()
    {
        require_auth();
        csrf_validate();
        $current = $_POST['current_password'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['password_confirmation'] ?? '';

        if (!password_verify($current, $this->currentHash())) {
            $_SESSION['flash_error'] = 'A senha atual está incorreta.';
        } elseif ($e = AccountSecurity::validatePassword($password, $confirm)) {
            $_SESSION['flash_error'] = $e;
        } else {
            $this->pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($password, PASSWORD_DEFAULT), auth_user()['id']]);
            session_regenerate_id(true);
            $_SESSION['flash'] = 'Senha alterada com sucesso.';
        }
        redirect('?route=settings');
    }

    public function regenerateCode()
    {
        require_auth();
        csrf_validate();
        if (!password_verify($_POST['current_password'] ?? '', $this->currentHash())) {
            $_SESSION['flash_error'] = 'A senha atual está incorreta.';
            redirect('?route=settings');
        }
        $_SESSION['recovery_code'] = $this->security->newRecoveryCode((int)auth_user()['id']);
        $_SESSION['recovery_next'] = '?route=settings';
        $_SESSION['flash'] = 'Novo código gerado. O código anterior não vale mais.';
        redirect('?route=recovery-code');
    }
}
