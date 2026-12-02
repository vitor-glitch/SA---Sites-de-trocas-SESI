<?php
// Uso: php scripts/create_admin.php email@estudante.sesisenai.org.br "Nome Completo" senha [admin|director]
if (PHP_SAPI !== 'cli') exit(1);
[$_, $email, $name, $password] = array_pad($argv, 4, null);
$role = $argv[4] ?? 'admin';
if (!$email || !$name || !$password || strlen($password) < 8 || !in_array($role, ['admin', 'director'], true)) {
    fwrite(STDERR, "Uso: php scripts/create_admin.php EMAIL \"NOME\" SENHA(min 8) [admin|director]\n");
    exit(1);
}
$_SERVER['REQUEST_METHOD'] = 'CLI';
require dirname(__DIR__) . '/app/Helpers/bootstrap.php';
$s = $pdo->prepare('INSERT INTO users(email,password_hash,full_name,public_name,role,status,email_verified_at) VALUES(?,?,?,?,?,"active",NOW())
 ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),role=VALUES(role),status="active"');
$s->execute([mb_strtolower(trim($email)), password_hash($password, PASSWORD_DEFAULT), $name, $name, $role]);
echo "Usuário {$email} ({$role}) pronto.\n";
