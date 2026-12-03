<?php
class AuthController
{
    private PDO $pdo;
    private User $users;
    private AccountSecurity $security;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->users = new User($pdo);
        $this->security = new AccountSecurity($pdo);
    }

    public function login() { view('auth/login', ['title' => 'Entrar no TrocAÍ']); }

    public function register() { view('auth/register', ['title' => 'Criar conta']); }

    public function store()
    {
        csrf_validate();
        $email = mb_strtolower(trim($_POST['email'] ?? ''));
        $full = trim($_POST['full_name'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['password_confirmation'] ?? '';

        $error = null;
        if (!str_ends_with($email, '@estudante.sesisenai.org.br')) $error = 'Use seu e-mail institucional @estudante.sesisenai.org.br.';
        elseif (mb_strlen($full) < 5) $error = 'Informe seu nome completo.';
        elseif ($e = AccountSecurity::validatePassword($password, $confirm)) $error = $e;
        elseif ($this->users->findByEmail($email)) $error = 'Este e-mail já possui uma conta.';

        if ($error) {
            view('auth/register', ['title' => 'Criar conta', 'error' => $error]);
            return;
        }

        $id = $this->users->create(['email' => $email, 'full_name' => $full, 'password' => $password]);
        $_SESSION['recovery_code'] = $this->security->newRecoveryCode($id);
        $_SESSION['recovery_next'] = '?route=login';
        $_SESSION['flash'] = getenv('APP_AUTO_ACTIVATE') === '0'
            ? 'Conta criada. Aguarde a ativação pelo administrador.'
            : 'Conta criada. Você já pode entrar.';
        redirect('?route=recovery-code');
    }

    public function authenticate()
    {
        csrf_validate();
        $email = mb_strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if ($this->security->tooManyAttempts($email)) {
            view('auth/login', ['title' => 'Entrar', 'error' => 'Muitas tentativas. Aguarde 15 minutos e tente de novo.']);
            return;
        }

        $user = $this->users->findByEmail($email);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $this->security->recordAttempt($email, false);
            view('auth/login', ['title' => 'Entrar', 'error' => 'E-mail ou senha inválidos.']);
            return;
        }
        if ($user['status'] !== 'active') {
            $msg = $user['status'] === 'pending' ? 'Sua conta ainda não foi ativada pelo administrador.' : 'Sua conta está bloqueada. Procure a secretaria.';
            view('auth/login', ['title' => 'Entrar', 'error' => $msg]);
            return;
        }

        $this->security->recordAttempt($email, true);
        session_regenerate_id(true);
        $theme = $this->pdo->prepare('SELECT theme FROM user_preferences WHERE user_id=?');
        $theme->execute([(int)$user['id']]);
        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'full_name' => $user['full_name'],
            'public_name' => $user['public_name'],
            'role' => $user['role'],
            'theme' => $theme->fetchColumn() ?: ((($_COOKIE['theme'] ?? '') === 'dark') ? 'dark' : 'light'),
        ];

        // Contas antigas (antes do código de recuperação) recebem um código no primeiro login.
        if (empty($user['recovery_code_hash'])) {
            $_SESSION['recovery_code'] = $this->security->newRecoveryCode((int)$user['id']);
            $_SESSION['recovery_next'] = '?route=home';
            redirect('?route=recovery-code');
        }
        redirect('?route=home');
    }

    public function logout()
    {
        $_SESSION = [];
        if (isset($_COOKIE[session_name()])) setcookie(session_name(), '', time() - 3600, '/');
        session_destroy();
        redirect('?route=login');
    }

    /** Tela "Esqueci minha senha": e-mail + código (pessoal ou do admin) + nova senha. */
    public function forgot() { view('auth/forgot', ['title' => 'Recuperar senha']); }

    public function resetWithCode()
    {
        csrf_validate();
        $email = mb_strtolower(trim($_POST['email'] ?? ''));
        $code = $_POST['code'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['password_confirmation'] ?? '';
        $fail = fn(string $msg) => view('auth/forgot', ['title' => 'Recuperar senha', 'error' => $msg, 'email' => $email]);

        if ($this->security->tooManyAttempts($email)) { $fail('Muitas tentativas. Aguarde 15 minutos e tente de novo.'); return; }
        if ($e = AccountSecurity::validatePassword($password, $confirm)) { $fail($e); return; }

        $user = $this->users->findByEmail($email);
        $match = $user ? $this->security->checkCode($user, $code) : null;
        if (!$match) {
            $this->security->recordAttempt($email, false);
            $fail('E-mail ou código inválido.');
            return;
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            if (is_array($match)) {
                $this->pdo->prepare('UPDATE password_resets SET used_at=NOW() WHERE id=?')->execute([$match[1]]);
            }
            // O código usado deixa de valer: sempre gera um novo código pessoal.
            $newCode = $this->security->newRecoveryCode((int)$user['id']);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            error_log('Password reset failed: ' . $e->getMessage());
            $fail('Não foi possível concluir a operação.');
            return;
        }

        $this->security->recordAttempt($email, true);
        $_SESSION['recovery_code'] = $newCode;
        $_SESSION['recovery_next'] = '?route=login';
        $_SESSION['flash'] = 'Senha alterada com sucesso. Entre com a nova senha.';
        redirect('?route=recovery-code');
    }

    /** Mostra o código de recuperação uma única vez. */
    public function recoveryCode()
    {
        $code = $_SESSION['recovery_code'] ?? null;
        $next = $_SESSION['recovery_next'] ?? '?route=home';
        unset($_SESSION['recovery_code'], $_SESSION['recovery_next']);
        if (!$code) redirect($next);
        view('auth/recovery-code', ['title' => 'Seu código de recuperação', 'code' => $code, 'next' => $next]);
    }
}
