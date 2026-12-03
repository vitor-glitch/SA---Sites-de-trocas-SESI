<?php
/** Painel da direção: cadastra achados e perdidos e confirma as retiradas pedidas pelos alunos. */
class DirectorController
{
    private PDO $pdo;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function index(array $extra = [])
    {
        require_role(['director', 'admin']);
        $claims = $this->pdo->query("SELECT c.*, i.title item_title, i.photo_path, u.full_name, u.email, u.class_name
            FROM lost_found_claims c JOIN lost_found i ON i.id=c.item_id JOIN users u ON u.id=c.user_id
            WHERE c.status='pending' AND i.status='available' ORDER BY c.created_at")->fetchAll();
        $items = $this->pdo->query("SELECT i.*, (SELECT COUNT(*) FROM lost_found_claims c WHERE c.item_id=i.id AND c.status='pending') pending
            FROM lost_found i WHERE i.status='available' ORDER BY i.created_at DESC")->fetchAll();
        $returned = $this->pdo->query("SELECT i.*, u.full_name returned_name, u.email returned_email
            FROM lost_found i LEFT JOIN users u ON u.id=i.returned_to
            WHERE i.status='resolved' ORDER BY i.resolved_at DESC LIMIT 30")->fetchAll();
        view('director/index', ['title' => 'Painel da direção', 'claims' => $claims, 'items' => $items, 'returned' => $returned] + $extra);
    }

    public function store()
    {
        $me = require_role(['director', 'admin']);
        csrf_validate();
        $old = [
            'title' => trim($_POST['title'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'found_location' => trim($_POST['found_location'] ?? ''),
            'found_at' => trim($_POST['found_at'] ?? ''),
        ];
        $foundAt = DateTime::createFromFormat('!Y-m-d', $old['found_at']);
        $error = null;
        if (mb_strlen($old['title']) < 3) $error = 'O nome do objeto precisa ter pelo menos 3 caracteres.';
        elseif (mb_strlen($old['description']) < 10) $error = 'A descrição precisa ter pelo menos 10 caracteres (cor, marca, detalhes).';
        elseif (!$foundAt || $foundAt > new DateTime('today')) $error = 'Informe uma data válida (não pode ser no futuro).';
        elseif ($e = ImageUpload::error($_FILES['photo'] ?? null)) $error = $e;
        if ($error) { $this->index(['error' => $error, 'old' => $old]); return; }

        try {
            $photo = ImageUpload::store($_FILES['photo'] ?? null, 'lost-found');
            $this->pdo->prepare("INSERT INTO lost_found(director_id,title,description,photo_path,found_location,found_at,status) VALUES(?,?,?,?,?,?,'available')")
                ->execute([$me['id'], $old['title'], $old['description'], $photo, $old['found_location'] ?: null, $foundAt->format('Y-m-d')]);
        } catch (Throwable $e) {
            error_log('Cadastrar achado falhou: ' . $e->getMessage());
            $this->index(['error' => 'Não foi possível cadastrar o objeto por um erro no servidor.', 'old' => $old]);
            return;
        }
        $_SESSION['flash'] = 'Objeto "' . $old['title'] . '" publicado em Achados e Perdidos.';
        redirect('?route=director');
    }

    /** Confirma ou recusa uma solicitação de retirada. */
    public function decide()
    {
        $me = require_role(['director', 'admin']);
        csrf_validate();
        $id = (int)($_POST['claim_id'] ?? 0);
        $approve = ($_POST['decision'] ?? '') === 'approve';
        $note = mb_substr(trim($_POST['note'] ?? ''), 0, 255);

        $s = $this->pdo->prepare("SELECT c.*, i.title, i.status item_status FROM lost_found_claims c JOIN lost_found i ON i.id=c.item_id WHERE c.id=?");
        $s->execute([$id]);
        $claim = $s->fetch();
        if (!$claim || $claim['status'] !== 'pending' || $claim['item_status'] !== 'available') {
            $_SESSION['flash_error'] = 'Esta solicitação já foi respondida.';
            redirect('?route=director');
        }
        if (!$approve && mb_strlen($note) < 3) {
            $_SESSION['flash_error'] = 'Informe o motivo da recusa.';
            redirect('?route=director');
        }

        $notify = $this->pdo->prepare("INSERT INTO notifications(user_id,type,title,message,link) VALUES(?,'lost_found',?,?,'?route=lost-found')");
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare("UPDATE lost_found_claims SET status=?, decided_by=?, decided_at=NOW(), decision_note=? WHERE id=? AND status='pending'")
                ->execute([$approve ? 'approved' : 'rejected', $me['id'], $note ?: null, $id]);
            if ($approve) {
                $this->pdo->prepare("UPDATE lost_found SET status='resolved', resolved_at=NOW(), returned_to=? WHERE id=?")
                    ->execute([$claim['user_id'], $claim['item_id']]);
                // Outras solicitações do mesmo objeto são recusadas automaticamente.
                $others = $this->pdo->prepare("SELECT user_id FROM lost_found_claims WHERE item_id=? AND status='pending'");
                $others->execute([$claim['item_id']]);
                foreach ($others->fetchAll(PDO::FETCH_COLUMN) as $uid) {
                    $notify->execute([$uid, 'Retirada recusada', 'O objeto "' . $claim['title'] . '" foi entregue a outra pessoa.']);
                }
                $this->pdo->prepare("UPDATE lost_found_claims SET status='rejected', decided_by=?, decided_at=NOW(), decision_note='Objeto entregue a outra pessoa.' WHERE item_id=? AND status='pending'")
                    ->execute([$me['id'], $claim['item_id']]);
                $notify->execute([$claim['user_id'], 'Retirada confirmada', 'A direção confirmou que você retirou "' . $claim['title'] . '".']);
            } else {
                $notify->execute([$claim['user_id'], 'Retirada recusada', 'A direção recusou sua solicitação para "' . $claim['title'] . '". Motivo: ' . $note]);
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            error_log('Decidir retirada falhou: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Não foi possível salvar a decisão.';
            redirect('?route=director');
        }
        $_SESSION['flash'] = $approve ? 'Retirada de "' . $claim['title'] . '" confirmada.' : 'Solicitação recusada.';
        redirect('?route=director');
    }

    /** Tira um objeto da lista (cadastrado por engano, descartado, doado...). */
    public function removeItem()
    {
        $me = require_role(['director', 'admin']);
        csrf_validate();
        $id = (int)($_POST['item_id'] ?? 0);
        $u = $this->pdo->prepare("UPDATE lost_found SET status='removed' WHERE id=? AND status='available'");
        $u->execute([$id]);
        if ($u->rowCount()) {
            $this->pdo->prepare("UPDATE lost_found_claims SET status='rejected', decided_by=?, decided_at=NOW(), decision_note='Objeto retirado da lista pela direção.' WHERE item_id=? AND status='pending'")
                ->execute([$me['id'], $id]);
            $_SESSION['flash'] = 'Objeto removido da lista.';
        }
        redirect('?route=director');
    }
}
