<?php
// Registra o pódio do mês que terminou. Rode no dia 1º (ver docs/DEPLOYMENT.md).
// Opcional: a página de ranking também registra o pódio automaticamente na primeira visita do mês.
$_SERVER['REQUEST_METHOD'] = 'CLI';
require dirname(__DIR__) . '/app/Helpers/bootstrap.php';
$period = Ranking::previousPeriod();
$ranking = new Ranking($pdo);
$ranking->recordWinners($period);
echo 'Pódio de ' . $period . ': ' . count($ranking->winners($period)) . ' registrado(s).' . PHP_EOL;
