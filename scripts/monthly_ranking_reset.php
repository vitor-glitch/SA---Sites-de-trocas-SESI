<?php
require dirname(__DIR__) . '/app/Helpers/bootstrap.php';
$period=date('Y-m');
$pdo->exec("CREATE TABLE IF NOT EXISTS ranking_monthly_archive (period CHAR(7) NOT NULL,user_id BIGINT UNSIGNED NOT NULL,points INT UNSIGNED NOT NULL,PRIMARY KEY(period,user_id)) ENGINE=InnoDB");
$s=$pdo->prepare('INSERT IGNORE INTO ranking_monthly_archive(period,user_id,points) SELECT ?,user_id,SUM(points) FROM ranking_points WHERE period=? GROUP BY user_id');
$s->execute([$period,$period]);
echo 'Arquivo mensal preparado para '.$period.PHP_EOL;
