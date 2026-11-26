<?php
require dirname(__DIR__) . '/app/Helpers/bootstrap.php';
$s=$pdo->prepare("UPDATE swaps SET status='archived',archived_at=NOW(),last_updated_at=NOW() WHERE status='active' AND last_updated_at < DATE_SUB(NOW(),INTERVAL 60 DAY)");
$s->execute();
echo 'Arquivados: '.$s->rowCount().PHP_EOL;
