<?php
/** Avaliação depois da troca concluída: cada participante avalia o outro uma única vez. */
class RatingController
{
    private PDO $pdo;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function store()
    {
        $me = require_student();
        csrf_validate();
        $swapId = (int)($_POST['swap_id'] ?? 0);
        $stars = (int)($_POST['stars'] ?? 0);
        $comment = mb_substr(trim($_POST['comment'] ?? ''), 0, 500);
        $back = '?route=swap&id=' . $swapId;

        $s = $this->pdo->prepare("SELECT * FROM swaps WHERE id=? AND status='completed'");
        $s->execute([$swapId]);
        $swap = $s->fetch();
        $owner = (int)($swap['user_id'] ?? 0);
        $partner = (int)($swap['completion_partner_id'] ?? 0);
        if (!$swap || !in_array((int)$me['id'], [$owner, $partner], true)) {
            http_response_code(403); exit('Avaliação permitida somente para quem participou da troca concluída.');
        }
        if ($stars < 1 || $stars > 5) {
            $_SESSION['flash_error'] = 'Escolha de 1 a 5 estrelas.';
            redirect($back);
        }
        $reviewed = (int)$me['id'] === $owner ? $partner : $owner;

        $this->pdo->beginTransaction();
        try {
            $i = $this->pdo->prepare('INSERT IGNORE INTO ratings(swap_id,reviewer_id,reviewed_id,stars,comment) VALUES(?,?,?,?,?)');
            $i->execute([$swapId, $me['id'], $reviewed, $stars, $comment !== '' ? $comment : null]);
            if ($i->rowCount() === 0) {
                $this->pdo->rollBack();
                $_SESSION['flash_error'] = 'Você já avaliou esta troca.';
                redirect($back);
            }
            $ratingId = (int)$this->pdo->lastInsertId();
            $this->pdo->prepare('UPDATE users SET average_rating=(SELECT COALESCE(AVG(stars),0) FROM ratings WHERE reviewed_id=?), rating_count=(SELECT COUNT(*) FROM ratings WHERE reviewed_id=?) WHERE id=?')
                ->execute([$reviewed, $reviewed, $reviewed]);
            if ($stars >= 4) {
                $ranking = new Ranking($this->pdo);
                $ranking->award($reviewed, 'positive_rating', $ratingId, $ranking->setting('positive_participation', 25));
            }
            $this->pdo->prepare("INSERT INTO notifications(user_id,type,title,message,link) VALUES(?,'rating','Você recebeu uma avaliação',?,?)")
                ->execute([$reviewed, $me['public_name'] . ' avaliou você com ' . $stars . ' estrela(s).', '?route=profile&id=' . $reviewed]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            error_log('Avaliação falhou: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Não foi possível salvar a avaliação.';
            redirect($back);
        }
        $_SESSION['flash'] = 'Avaliação enviada. Obrigado!';
        redirect($back);
    }
}
