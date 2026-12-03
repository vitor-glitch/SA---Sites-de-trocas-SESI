<?php
// Cria uma conta de EXEMPLO da direção, com alguns objetos em Achados e Perdidos,
// para demonstrar como o painel da direção funciona.
// Uso: php scripts/demo_direcao.php [SENHA]   (sem senha, usa Direcao@2026)
// Rodar de novo não duplica nada: só redefine a senha e reativa a conta.
if (PHP_SAPI !== 'cli') exit(1);
$email = 'diretora.exemplo@sesisenai.org.br';
$name = 'Diretora (exemplo)';
$password = $argv[1] ?? 'Direcao@2026';
if (strlen($password) < 8) { fwrite(STDERR, "A senha precisa ter pelo menos 8 caracteres.\n"); exit(1); }

$_SERVER['REQUEST_METHOD'] = 'CLI';
require dirname(__DIR__) . '/app/Helpers/bootstrap.php';

$pdo->prepare('INSERT INTO users(email,password_hash,full_name,public_name,role,status,email_verified_at) VALUES(?,?,?,?,"director","active",NOW())
 ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),role="director",status="active"')
    ->execute([$email, password_hash($password, PASSWORD_DEFAULT), $name, $name]);
$id = $pdo->prepare('SELECT id FROM users WHERE email=?');
$id->execute([$email]);
$id = (int)$id->fetchColumn();

// Código de recuperação já definido, para o primeiro login ir direto ao site.
$sec = new AccountSecurity($pdo);
$has = $pdo->prepare('SELECT recovery_code_hash FROM users WHERE id=?');
$has->execute([$id]);
if (!$has->fetchColumn()) $sec->newRecoveryCode($id);

$count = $pdo->prepare('SELECT COUNT(*) FROM lost_found WHERE director_id=?');
$count->execute([$id]);
if ((int)$count->fetchColumn() === 0) {
    $items = [
        ['Garrafa térmica azul', 'Garrafa térmica azul-marinho de 500 ml, com adesivo de estrela na tampa.', 'Quadra de esportes', '-2 days'],
        ['Casaco moletom cinza', 'Moletom cinza com capuz, tamanho M, sem nome na etiqueta.', 'Sala 12', '-5 days'],
        ['Fone de ouvido com fio', 'Fone branco com fio, dentro de um estojinho preto.', 'Biblioteca', '-1 day'],
    ];
    $ins = $pdo->prepare("INSERT INTO lost_found(director_id,title,description,photo_path,found_location,found_at,status) VALUES(?,?,?,NULL,?,?,'available')");
    foreach ($items as [$title, $desc, $where, $when]) $ins->execute([$id, $title, $desc, $where, date('Y-m-d', strtotime($when))]);
    echo "3 objetos de exemplo publicados em Achados e Perdidos.\n";
}

echo "Conta de exemplo da direção pronta:\n  E-mail: {$email}\n  Senha:  {$password}\n";
