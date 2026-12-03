<?php
/**
 * Confirmação de troca em duas etapas:
 *  1. dono (escolhendo com quem trocou) ou a outra pessoa pede a confirmação;
 *  2. a outra parte confirma. Só então a troca é concluída e os pontos são dados.
 * Só pode ser parceiro quem tem uma conversa com o dono do anúncio.
 */
class SwapCompletionController
{
    private PDO $pdo;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    private function swap(int $id): array
    {
        $s = $this->pdo->prepare('SELECT * FROM swaps WHERE id=?');
        $s->execute([$id]);
        $swap = $s->fetch();
        if (!$swap || $swap['status'] === 'removed') { http_response_code(404); view('errors/404'); exit; }
        return $swap;
    }

    private function back(int $id, string $msg, bool $error = false): never
    {
        $_SESSION[$error ? 'flash_error' : 'flash'] = $msg;
        redirect('?route=swap&id=' . $id);
    }

    /** Pessoas que conversaram com o dono — candidatas a parceiro da troca. */
    public static function candidates(PDO $pdo, array $swap): array
    {
        $s = $pdo->prepare('SELECT DISTINCT u.id,u.public_name, MAX(c.swap_id=?) about_this
            FROM conversation_participants me
            JOIN conversations c ON c.id=me.conversation_id
            JOIN conversation_participants other ON other.conversation_id=c.id AND other.user_id<>me.user_id
            JOIN users u ON u.id=other.user_id AND u.status=\'active\'
            WHERE me.user_id=? GROUP BY u.id,u.public_name ORDER BY about_this DESC, u.public_name');
        $s->execute([$swap['id'], $swap['user_id']]);
        return $s->fetchAll();
    }

    private function notify(int $userId, string $title, string $message, int $swapId): void
    {
        $this->pdo->prepare("INSERT INTO notifications(user_id,type,title,message,link) VALUES(?,'swap_completion',?,?,?)")
            ->execute([$userId, $title, $message, '?route=swap&id=' . $swapId]);
    }

    public function request()
    {
        $me = require_student();
        csrf_validate();
        $swap = $this->swap((int)($_POST['swap_id'] ?? 0));
        $id = (int)$swap['id'];
        if ($swap['status'] !== 'active') $this->back($id, 'Este anúncio não está mais ativo.', true);
        if ($swap['completion_requested_by']) $this->back($id, 'Já existe um pedido de confirmação para esta troca.', true);

        $owner = (int)$swap['user_id'];
        $candidateIds = array_map(fn($c) => (int)$c['id'], self::candidates($this->pdo, $swap));
        if ((int)$me['id'] === $owner) {
            $partner = (int)($_POST['partner_id'] ?? 0);
            if (!in_array($partner, $candidateIds, true)) $this->back($id, 'Escolha com quem você fez a troca.', true);
        } elseif (in_array((int)$me['id'], $candidateIds, true)) {
            $partner = (int)$me['id'];
        } else {
            http_response_code(403); exit('Você precisa conversar com o dono antes de confirmar uma troca.');
        }

        $this->pdo->prepare('UPDATE swaps SET completion_requested_by=?, completion_partner_id=? WHERE id=? AND completion_requested_by IS NULL')
            ->execute([$me['id'], $partner, $id]);
        $other = (int)$me['id'] === $owner ? $partner : $owner;
        $this->notify($other, 'Confirme a troca', $me['public_name'] . ' informou que a troca de "' . $swap['title'] . '" foi feita. Confirme no anúncio.', $id);
        $this->back($id, 'Pedido enviado. A troca será concluída quando a outra pessoa confirmar.');
    }

    public function confirm()
    {
        $me = require_student();
        csrf_validate();
        $swap = $this->swap((int)($_POST['swap_id'] ?? 0));
        $id = (int)$swap['id'];
        $owner = (int)$swap['user_id'];
        $partner = (int)$swap['completion_partner_id'];
        $requester = (int)$swap['completion_requested_by'];
        $confirmer = $requester === $owner ? $partner : $owner;
        if ($swap['status'] !== 'active' || !$requester || (int)$me['id'] !== $confirmer) {
            $this->back($id, 'Não há confirmação pendente para você neste anúncio.', true);
        }

        $ranking = new Ranking($this->pdo);
        $this->pdo->beginTransaction();
        try {
            $u = $this->pdo->prepare("UPDATE swaps SET status='completed', completed_at=NOW() WHERE id=? AND status='active'");
            $u->execute([$id]);
            if ($u->rowCount() !== 1) throw new RuntimeException('troca já concluída');
            $c = $this->pdo->prepare('INSERT IGNORE INTO swap_confirmations(swap_id,confirmer_id) VALUES(?,?)');
            $c->execute([$id, $owner]);
            $c->execute([$id, $partner]);
            $done = $this->pdo->prepare("SELECT COUNT(*) FROM swaps WHERE status='completed' AND (user_id=? OR completion_partner_id=?)");
            foreach ([$owner, $partner] as $user) {
                $ranking->award($user, 'completed_swap', $id, $ranking->setting('completed_swap', 100));
                $done->execute([$user, $user]);
                if ((int)$done->fetchColumn() === 1) $ranking->award($user, 'first_swap', $id, $ranking->setting('first_swap', 50));
            }
            $this->notify($requester, 'Troca concluída', 'A troca de "' . $swap['title'] . '" foi confirmada. Avalie a outra pessoa!', $id);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            error_log('Confirmar troca falhou: ' . $e->getMessage());
            $this->back($id, 'Não foi possível confirmar a troca.', true);
        }
        $this->back($id, 'Troca concluída! Vocês ganharam pontos no ranking. Agora avalie a outra pessoa.');
    }

    /** Cancela o pedido (quem pediu) ou recusa (quem deveria confirmar). */
    public function cancel()
    {
        $me = require_student();
        csrf_validate();
        $swap = $this->swap((int)($_POST['swap_id'] ?? 0));
        $id = (int)$swap['id'];
        $involved = [(int)$swap['user_id'], (int)$swap['completion_partner_id']];
        if ($swap['status'] !== 'active' || !$swap['completion_requested_by'] || !in_array((int)$me['id'], $involved, true)) {
            $this->back($id, 'Não há pedido de confirmação para cancelar.', true);
        }
        $this->pdo->prepare('UPDATE swaps SET completion_requested_by=NULL, completion_partner_id=NULL WHERE id=?')->execute([$id]);
        $other = (int)$me['id'] === $involved[0] ? $involved[1] : $involved[0];
        $this->notify($other, 'Confirmação de troca cancelada', $me['public_name'] . ' cancelou a confirmação da troca de "' . $swap['title'] . '".', $id);
        $this->back($id, 'Pedido de confirmação cancelado.');
    }
}
