<?php
declare(strict_types=1);
$envFile = dirname(__DIR__, 2) . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) continue;
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        if ($key !== '' && getenv($key) === false) putenv($key . '=' . trim($value, "\""));
    }
}
date_default_timezone_set('America/Sao_Paulo');

$config = require dirname(__DIR__, 2) . '/config/app.php';
$dbConfig = require dirname(__DIR__, 2) . '/config/database.php';

ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.use_strict_mode', '1');
if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')) {
    ini_set('session.cookie_secure', '1');
}
// Sessões guardadas no próprio projeto, válidas por 8 horas.
// (O Ubuntu apaga as sessões da pasta padrão depois de 24 minutos, o que causava "Requisição inválida".)
$sessionDir = dirname(__DIR__, 2) . '/storage/sessions';
if (!is_dir($sessionDir)) @mkdir($sessionDir, 0700, true);
if (is_dir($sessionDir) && is_writable($sessionDir)) {
    session_save_path($sessionDir);
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '100');
}
ini_set('session.gc_maxlifetime', (string)(8 * 3600));
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name($config['session_name']);
    session_start();
}

spl_autoload_register(function (string $class) {
    $base = dirname(__DIR__, 2);
    $paths = [$base . '/app/Models/' . $class . '.php', $base . '/app/Controllers/' . $class . '.php', $base . '/app/Services/' . $class . '.php', $base . '/app/Middleware/' . $class . '.php'];
    foreach ($paths as $path) {
        if (is_file($path)) { require_once $path; return; }
    }
});

try {
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $dbConfig['host'], $dbConfig['port'], $dbConfig['database'], $dbConfig['charset']);
    $pdo = new PDO($dsn, $dbConfig['username'], $dbConfig['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
    // Datas do banco (NOW(), CURRENT_TIMESTAMP) no mesmo fuso do PHP (America/Sao_Paulo).
    $pdo->exec("SET time_zone = '" . date('P') . "'");
} catch (Throwable $e) {
    http_response_code(500);
    error_log('Database connection failed: ' . $e->getMessage());
    exit('O serviço está temporariamente indisponível.');
}

function csrf_token(): string { if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32)); return $_SESSION['_csrf']; }
function ini_bytes(string $v): int { $v = trim($v); $n = (int)$v; return match (strtolower(substr($v, -1))) { 'g' => $n * 1024 ** 3, 'm' => $n * 1024 ** 2, 'k' => $n * 1024, default => $n }; }
function csrf_validate(): void
{
    if (hash_equals($_SESSION['_csrf'] ?? '', $_POST['_csrf'] ?? '')) return;
    // O PHP descarta o formulário inteiro quando o envio passa de post_max_size.
    $limit = ini_bytes((string)ini_get('post_max_size'));
    if ($limit > 0 && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > $limit) {
        $_SESSION['flash_error'] = 'Os arquivos enviados são grandes demais (limite total: ' . round($limit / 1024 / 1024) . ' MB). Envie fotos menores.';
    } else {
        $_SESSION['flash_error'] = 'Sua sessão expirou ou a página ficou aberta por muito tempo. Tente de novo.';
    }
    redirect(back_url());
}
/** Volta para a página anterior do próprio site, ou para a página GET da rota atual. */
function back_url(): string
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
        $q = parse_url($ref, PHP_URL_QUERY);
        return '?' . ($q ?: 'route=home');
    }
    $route = '/' . trim($_GET['route'] ?? 'home', '/');
    return isset($GLOBALS['routes']['GET ' . $route]) ? '?route=' . ltrim($route, '/') : '?route=home';
}
function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $path): never { header('Location: ' . $path); exit; }
function auth_user(): ?array { return $_SESSION['user'] ?? null; }
function require_auth(): array { $u = auth_user(); if (!$u) redirect('?route=login'); return $u; }
function require_role(array $roles): array { $u = require_auth(); if (!in_array($u['role'], $roles, true)) { http_response_code(403); exit('Acesso negado.'); } return $u; }
/** Admin e direção são equipe da escola: moderam, mas não participam das trocas como alunos. */
function is_staff(?array $u = null): bool { $u = $u ?? auth_user(); return $u !== null && in_array($u['role'] ?? '', ['admin', 'director'], true); }
function staff_home(?array $u = null): string { $u = $u ?? auth_user(); return ($u['role'] ?? '') === 'admin' ? '?route=admin' : '?route=director'; }
function require_student(): array
{
    $u = require_auth();
    if (is_staff($u)) {
        $_SESSION['flash_error'] = ($u['role'] === 'admin' ? 'A conta de administrador' : 'A conta da direção') . ' não participa das trocas: não cria anúncios, não conversa com alunos, não favorita nem confirma trocas.';
        redirect(($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? back_url() : staff_home($u));
    }
    return $u;
}
function view(string $template, array $data = []): void { extract($data); require dirname(__DIR__, 2) . '/app/Views/layout/header.php'; require dirname(__DIR__, 2) . '/app/Views/' . $template . '.php'; require dirname(__DIR__, 2) . '/app/Views/layout/footer.php'; }

// Confere a conta a cada requisição: suspensão/exclusão pelo admin derruba a sessão na hora,
// e mudanças de perfil (role) passam a valer sem precisar sair e entrar de novo.
if (!empty($_SESSION['user']['id'])) {
    $check = $pdo->prepare('SELECT status, role, public_name, full_name FROM users WHERE id=?');
    $check->execute([(int)$_SESSION['user']['id']]);
    $current = $check->fetch();
    if (!$current || $current['status'] !== 'active') {
        unset($_SESSION['user']);
        session_regenerate_id(true);
        $_SESSION['flash_error'] = $current && $current['status'] === 'suspended'
            ? 'Sua conta foi suspensa pela administração. Procure a secretaria.'
            : 'Sua sessão foi encerrada. Entre novamente.';
        if (PHP_SAPI !== 'cli') redirect('?route=login');
    } else {
        $_SESSION['user']['role'] = $current['role'];
        $_SESSION['user']['public_name'] = $current['public_name'];
        $_SESSION['user']['full_name'] = $current['full_name'];
    }
}
