<?php
/** Achados e perdidos para os alunos: ver objetos e pedir a confirmação de que retirou na direção. */
class LostFoundController
{
    private PDO $pdo;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function index()
    {
        $me = require_auth();
        $items = $this->pdo->query("SELECT * FROM lost_found WHERE status='available' ORDER BY COALESCE(found_at, DATE(created_at)) DESC, id DESC")->fetchAll();
        $s = $this->pdo->prepare("SELECT c.*, i.title item_title, i.status item_status FROM lost_found_claims c JOIN lost_found i ON i.id=c.item_id
            WHERE c.user_id=? AND c.status<>'cancelled' ORDER BY c.created_at DESC LIMIT 20");
        $s->execute([$me['id']]);
        $myClaims = $s->fetchAll();
        $pendingByItem = [];
        foreach ($myClaims as $c) if ($c['status'] === 'pending') $pendingByItem[(int)$c['item_id']] = $c;
        view('lost-found/index', ['title' => 'Achados e Perdidos', 'items' => $items, 'myClaims' => $myClaims, 'pendingByItem' => $pendingByItem]);
    }

    public function claim()
    {
        $me = require_student();
        csrf_validate();
        $itemId = (int)($_POST['item_id'] ?? 0);
        $message = mb_substr(trim($_POST['message'] ?? ''), 0, 500);

        $item = $this->pdo->prepare("SELECT id,title FROM lost_found WHERE id=? AND status='available'");
        $item->execute([$itemId]);
        $item = $item->fetch();
        if (!$item) {
            $_SESSION['flash_error'] = 'Este objeto não está mais disponível.';
            redirect('?route=lost-found');
        }
        $dup = $this->pdo->prepare("SELECT 1 FROM lost_found_claims WHERE item_id=? AND user_id=? AND status='pending'");
        $dup->execute([$itemId, $me['id']]);
        if ($dup->fetchColumn()) {
            $_SESSION['flash_error'] = 'Você já enviou uma solicitação para este objeto. Aguarde a direção.';
            redirect('?route=lost-found');
        }
        $this->pdo->prepare('INSERT INTO lost_found_claims(item_id,user_id,message) VALUES(?,?,?)')
            ->execute([$itemId, $me['id'], $message !== '' ? $message : null]);
        Notifier::sendToRole($this->pdo, 'director', 'lost_found', 'Nova solicitação de retirada', $me['full_name'] . ' informou que retirou "' . $item['title'] . '".', '?route=director');
        $_SESSION['flash'] = 'Solicitação enviada. A direção vai confirmar a retirada de "' . $item['title'] . '".';
        redirect('?route=lost-found');
    }

    public function cancel()
    {
        $me = require_student();
        csrf_validate();
        $this->pdo->prepare("UPDATE lost_found_claims SET status='cancelled' WHERE id=? AND user_id=? AND status='pending'")
            ->execute([(int)($_POST['claim_id'] ?? 0), $me['id']]);
        $_SESSION['flash'] = 'Solicitação cancelada.';
        redirect('?route=lost-found');
    }
}
