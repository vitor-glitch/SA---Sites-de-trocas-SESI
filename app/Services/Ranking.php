<?php
/**
 * Pontuação mensal. Os pontos ficam em ranking_points com o período (AAAA-MM),
 * então o ranking "zera" sozinho a cada mês: a página mostra só o mês atual.
 * Valores em ranking_settings: completed_swap, first_swap, positive_participation.
 */
class Ranking
{
    public const WINNERS = 3;

    public function __construct(private PDO $pdo) {}

    public function setting(string $key, int $default): int
    {
        $s = $this->pdo->prepare('SELECT setting_value FROM ranking_settings WHERE setting_key=?');
        $s->execute([$key]);
        $v = $s->fetchColumn();
        return $v === false ? $default : (int)$v;
    }

    /** Dá pontos uma única vez por (usuário, origem, id de origem, mês). */
    public function award(int $userId, string $source, int $sourceId, int $points): void
    {
        if ($points <= 0) return;
        $s = $this->pdo->prepare('INSERT IGNORE INTO ranking_points(user_id,period,points,source,source_id) VALUES(?,?,?,?,?)');
        $s->execute([$userId, date('Y-m'), $points, $source, $sourceId]);
    }

    public function top(string $period, int $limit = 50): array
    {
        $s = $this->pdo->prepare("SELECT u.id,u.public_name,SUM(r.points) points,
                SUM(r.source='completed_swap') swaps
            FROM ranking_points r JOIN users u ON u.id=r.user_id
            WHERE r.period=? AND u.status='active'
            GROUP BY u.id,u.public_name ORDER BY points DESC, swaps DESC, MIN(r.created_at) LIMIT " . (int)$limit);
        $s->execute([$period]);
        return $s->fetchAll();
    }

    /** Registra o pódio de um mês já encerrado (idempotente). */
    public function recordWinners(string $period): void
    {
        if ($period >= date('Y-m')) return;
        $ins = $this->pdo->prepare("INSERT IGNORE INTO ranking_winners(period,category,user_id,points) VALUES(?, ?, ?, ?)");
        foreach ($this->top($period, self::WINNERS) as $i => $row) {
            $ins->execute([$period, 'geral_' . ($i + 1), $row['id'], (int)$row['points']]);
        }
    }

    public function winners(string $period): array
    {
        $s = $this->pdo->prepare("SELECT w.category,w.points,u.id,u.public_name FROM ranking_winners w JOIN users u ON u.id=w.user_id WHERE w.period=? AND w.category LIKE 'geral_%' ORDER BY w.category");
        $s->execute([$period]);
        return $s->fetchAll();
    }

    public static function previousPeriod(): string
    {
        return date('Y-m', strtotime('first day of last month'));
    }

    public static function label(string $period): string
    {
        $months = ['janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro'];
        [$y, $m] = explode('-', $period);
        return $months[(int)$m - 1] . ' de ' . $y;
    }
}
