<?php
class RankingController
{
    private PDO $pdo;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function index()
    {
        $me = require_auth();
        $ranking = new Ranking($this->pdo);
        $period = date('Y-m');
        $previous = Ranking::previousPeriod();
        // Registra o pódio do mês passado na primeira visita do mês (não depende de cron).
        $ranking->recordWinners($previous);

        $rows = $ranking->top($period, 50);
        $myPoints = 0; $myPos = null;
        foreach ($rows as $i => $r) if ((int)$r['id'] === (int)$me['id']) { $myPoints = (int)$r['points']; $myPos = $i + 1; }
        if ($myPos === null) {
            $s = $this->pdo->prepare('SELECT COALESCE(SUM(points),0) FROM ranking_points WHERE user_id=? AND period=?');
            $s->execute([$me['id'], $period]);
            $myPoints = (int)$s->fetchColumn();
        }

        view('ranking/index', [
            'title' => 'Ranking', 'period' => $period, 'periodLabel' => Ranking::label($period),
            'ranking' => $rows, 'myPoints' => $myPoints, 'myPos' => $myPos,
            'winners' => $ranking->winners($previous), 'previousLabel' => Ranking::label($previous),
            'rules' => [
                'Troca concluída (cada participante)' => $ranking->setting('completed_swap', 100),
                'Primeira troca no TrocaAÍ (bônus)' => $ranking->setting('first_swap', 50),
                'Receber avaliação de 4 ou 5 estrelas' => $ranking->setting('positive_participation', 25),
            ],
            'daysLeft' => (int)date('t') - (int)date('j') + 1,
        ]);
    }
}
