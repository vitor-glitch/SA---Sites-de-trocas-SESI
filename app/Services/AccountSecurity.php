<?php
/**
 * Recuperação de conta sem e-mail:
 *  - código de recuperação pessoal (mostrado uma vez ao aluno, guardado só como hash);
 *  - código temporário gerado pelo administrador (válido por 24h, uso único);
 *  - limite de tentativas para login e recuperação.
 */
class AccountSecurity
{
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // sem 0/O, 1/I/L
    private const MAX_ATTEMPTS = 5;
    private const WINDOW_MINUTES = 15;

    public function __construct(private PDO $pdo) {}

    public static function generateCode(): string
    {
        $chars = '';
        for ($i = 0; $i < 12; $i++) {
            $chars .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }
        return implode('-', str_split($chars, 4));
    }

    public static function normalize(string $code): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper($code)) ?? '';
    }

    /** Gera e grava um novo código pessoal. Retorna o código em texto para mostrar uma única vez. */
    public function newRecoveryCode(int $userId): string
    {
        $code = self::generateCode();
        $s = $this->pdo->prepare('UPDATE users SET recovery_code_hash=? WHERE id=?');
        $s->execute([password_hash(self::normalize($code), PASSWORD_DEFAULT), $userId]);
        return $code;
    }

    /** Código temporário criado pelo administrador. Invalida códigos anteriores ainda não usados. */
    public function newAdminResetCode(int $userId): string
    {
        $code = self::generateCode();
        $this->pdo->prepare('UPDATE password_resets SET used_at=NOW() WHERE user_id=? AND used_at IS NULL')->execute([$userId]);
        $s = $this->pdo->prepare('INSERT INTO password_resets(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 24 HOUR))');
        $s->execute([$userId, hash('sha256', self::normalize($code))]);
        return $code;
    }

    /**
     * Confere o código (pessoal ou do administrador) do usuário.
     * Retorna 'personal', ['admin', resetId] ou null.
     */
    public function checkCode(array $user, string $code): string|array|null
    {
        $plain = self::normalize($code);
        if (strlen($plain) !== 12) return null;
        if (!empty($user['recovery_code_hash']) && password_verify($plain, $user['recovery_code_hash'])) {
            return 'personal';
        }
        $s = $this->pdo->prepare('SELECT id FROM password_resets WHERE user_id=? AND token_hash=? AND used_at IS NULL AND expires_at>NOW() LIMIT 1');
        $s->execute([$user['id'], hash('sha256', $plain)]);
        $id = $s->fetchColumn();
        return $id ? ['admin', (int)$id] : null;
    }

    public function tooManyAttempts(string $email): bool
    {
        $s = $this->pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE email=? AND ip_address=? AND successful=0 AND attempted_at > DATE_SUB(NOW(), INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE)');
        $s->execute([$email, self::ip()]);
        return (int)$s->fetchColumn() >= self::MAX_ATTEMPTS;
    }

    public function recordAttempt(string $email, bool $success): void
    {
        if ($success) {
            $this->pdo->prepare('DELETE FROM login_attempts WHERE email=? AND ip_address=? AND successful=0')->execute([$email, self::ip()]);
            return;
        }
        $this->pdo->prepare('INSERT INTO login_attempts(email,ip_address,successful) VALUES(?,?,0)')->execute([$email, self::ip()]);
    }

    public static function ip(): string
    {
        return substr($_SERVER['REMOTE_ADDR'] ?? 'cli', 0, 45);
    }

    public static function validatePassword(string $password, string $confirm): ?string
    {
        if (strlen($password) < 8) return 'A senha deve ter pelo menos 8 caracteres.';
        if (!hash_equals($password, $confirm)) return 'As senhas não coincidem.';
        return null;
    }
}
