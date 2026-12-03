<?php
/** Edição de anúncio: somente o dono, e somente enquanto o anúncio está ativo. */
class SwapEditController
{
    private const MAX_PHOTOS = 3;
    private PDO $pdo;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    /** Carrega o anúncio e garante que quem pede é o dono e que ainda pode ser editado. */
    private function ownSwap(int $id): array
    {
        $me = require_auth();
        $s = $this->pdo->prepare('SELECT * FROM swaps WHERE id=?');
        $s->execute([$id]);
        $swap = $s->fetch();
        if (!$swap || $swap['status'] === 'removed') { http_response_code(404); view('errors/404'); exit; }
        if ((int)$swap['user_id'] !== (int)$me['id']) { http_response_code(403); exit('Somente quem criou o anúncio pode editá-lo.'); }
        if ($swap['status'] !== 'active') {
            $_SESSION['flash_error'] = 'Só é possível editar anúncios ativos (este já foi trocado ou arquivado).';
            redirect('?route=swap&id=' . $id);
        }
        return $swap;
    }

    private function photos(int $swapId): array
    {
        $p = $this->pdo->prepare('SELECT id,storage_path FROM swap_photos WHERE swap_id=? ORDER BY sort_order,id');
        $p->execute([$swapId]);
        return $p->fetchAll();
    }

    private function form(array $swap, array $old, ?string $error = null): void
    {
        view('swaps/edit', [
            'title' => 'Editar anúncio', 'swap' => $swap, 'old' => $old, 'error' => $error,
            'photos' => $this->photos((int)$swap['id']),
            'categories' => $this->pdo->query('SELECT * FROM swap_categories WHERE active=1')->fetchAll(),
        ]);
    }

    public function edit()
    {
        $swap = $this->ownSwap((int)($_GET['id'] ?? 0));
        $this->form($swap, $swap + ['remove_photos' => []]);
    }

    /** Fotos novas enviadas no formulário, uma por item no formato de $_FILES de um arquivo só. */
    private static function newFiles(): array
    {
        $f = $_FILES['photos'] ?? null;
        if (!$f || !is_array($f['name'])) return [];
        $out = [];
        foreach ($f['name'] as $i => $name) {
            if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
            $out[] = ['name' => $name, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
        }
        return $out;
    }

    public function update()
    {
        csrf_validate();
        $swap = $this->ownSwap((int)($_POST['swap_id'] ?? 0));
        $id = (int)$swap['id'];
        $old = [
            'title' => trim($_POST['title'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'category_id' => (int)($_POST['category_id'] ?? 0),
            'condition_state' => $_POST['condition_state'] ?? '',
            'desired_items' => trim($_POST['desired_items'] ?? ''),
            'remove_photos' => array_map('intval', (array)($_POST['remove_photos'] ?? [])),
        ];
        $categories = array_map(fn($c) => (int)$c['id'], $this->pdo->query('SELECT id FROM swap_categories WHERE active=1')->fetchAll());
        $current = $this->photos($id);
        $remove = array_values(array_filter($current, fn($p) => in_array((int)$p['id'], $old['remove_photos'], true)));
        $files = self::newFiles();
        $total = count($current) - count($remove) + count($files);

        $error = null;
        if (mb_strlen($old['title']) < 3) $error = 'O título precisa ter pelo menos 3 caracteres.';
        elseif (mb_strlen($old['title']) > 160) $error = 'O título pode ter no máximo 160 caracteres.';
        elseif (mb_strlen($old['description']) < 10) $error = 'A descrição precisa ter pelo menos 10 caracteres.';
        elseif (!in_array($old['category_id'], $categories, true)) $error = 'Escolha uma categoria.';
        elseif (!in_array($old['condition_state'], ['Novo', 'Seminovo', 'Usado'], true)) $error = 'Escolha o estado de conservação.';
        elseif ($total < 1) $error = 'O anúncio precisa ter pelo menos uma foto.';
        elseif ($total > self::MAX_PHOTOS) $error = 'O anúncio pode ter no máximo ' . self::MAX_PHOTOS . ' fotos (remova alguma antes de adicionar).';
        else foreach ($files as $f) if ($e = ImageUpload::error($f)) { $error = $e; break; }
        if ($error) {
            error_log(sprintf('Editar anúncio falhou: usuario=%d anuncio=%d motivo=%s', auth_user()['id'], $id, $error));
            $this->form($swap, $old, $error);
            return;
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('UPDATE swaps SET title=?, description=?, category_id=?, condition_state=?, desired_items=?, last_updated_at=NOW() WHERE id=? AND user_id=?')
                ->execute([$old['title'], $old['description'], $old['category_id'], $old['condition_state'], $old['desired_items'], $id, auth_user()['id']]);
            $del = $this->pdo->prepare('DELETE FROM swap_photos WHERE id=? AND swap_id=?');
            foreach ($remove as $p) $del->execute([$p['id'], $id]);
            $ins = $this->pdo->prepare('INSERT INTO swap_photos(swap_id,storage_path,original_name,mime_type,sort_order) VALUES(?,?,?,?,99)');
            foreach ($files as $f) {
                $path = ImageUpload::store($f, 'swaps');
                $ins->execute([$id, $path, $f['name'], (new finfo(FILEINFO_MIME_TYPE))->file(dirname(__DIR__, 2) . '/storage/uploads/' . $path)]);
            }
            // Reorganiza a ordem das fotos: as que ficaram primeiro, depois as novas.
            $order = $this->pdo->prepare('UPDATE swap_photos SET sort_order=? WHERE id=?');
            foreach ($this->photos($id) as $i => $p) $order->execute([$i + 1, $p['id']]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            error_log(sprintf('Editar anúncio falhou: usuario=%d anuncio=%d motivo=erro servidor: %s', auth_user()['id'], $id, $e->getMessage()));
            $this->form($swap, $old, 'Não foi possível salvar as alterações por um erro no servidor.');
            return;
        }
        // Só apaga os arquivos depois que o banco foi atualizado.
        foreach ($remove as $p) @unlink(dirname(__DIR__, 2) . '/storage/uploads/' . $p['storage_path']);
        $_SESSION['flash'] = 'Anúncio atualizado.';
        redirect('?route=swap&id=' . $id);
    }
}
