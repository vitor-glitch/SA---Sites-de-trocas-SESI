<?php
/** Página de avisos: lista, abre (marca como lido e leva ao link) e marca todos como lidos. */
class NotificationController
{
    private PDO $pdo;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function index()
    {
        $me = require_auth();
        $s = $this->pdo->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC, id DESC LIMIT 60');
        $s->execute([$me['id']]);
        view('notifications/index', ['title' => 'Avisos', 'items' => $s->fetchAll()]);
    }

    public function open()
    {
        $me = require_auth();
        $s = $this->pdo->prepare('SELECT * FROM notifications WHERE id=? AND user_id=?');
        $s->execute([(int)($_GET['id'] ?? 0), $me['id']]);
        $n = $s->fetch();
        if (!$n) redirect('?route=notifications');
        $this->pdo->prepare('UPDATE notifications SET read_at=COALESCE(read_at,NOW()) WHERE id=?')->execute([$n['id']]);
        // Só links internos do próprio site.
        $link = (string)$n['link'];
        redirect(str_starts_with($link, '?route=') ? $link : '?route=notifications');
    }

    public function readAll()
    {
        $me = require_auth();
        csrf_validate();
        $this->pdo->prepare('UPDATE notifications SET read_at=NOW() WHERE user_id=? AND read_at IS NULL')->execute([$me['id']]);
        $_SESSION['flash'] = 'Todos os avisos foram marcados como lidos.';
        redirect('?route=notifications');
    }
}
