<?php
class SwapController{private PDO $pdo;public function __construct(PDO $pdo){$this->pdo=$pdo;}public function index(){require_auth();$mine=($_GET['mine']??'')==='1';$sql='SELECT s.*,u.public_name,c.name category_name FROM swaps s JOIN users u ON u.id=s.user_id JOIN swap_categories c ON c.id=s.category_id';$params=[];$sql.= $mine?' WHERE s.user_id=? AND s.status<>"removed"':' WHERE s.status="active"';if($mine)$params[]=(int)auth_user()['id'];$sql.=' ORDER BY s.created_at DESC';$s=$this->pdo->prepare($sql);$s->execute($params);view('swaps/index',['title'=>'Trocas','swaps'=>$s->fetchAll(),'mine'=>$mine]);}public function show(){require_auth();$id=(int)($_GET['id']??0);$s=$this->pdo->prepare('SELECT s.*,u.public_name,u.id owner_id,c.name category_name FROM swaps s JOIN users u ON u.id=s.user_id JOIN swap_categories c ON c.id=s.category_id WHERE s.id=?');$s->execute([$id]);$swap=$s->fetch();if(!$swap||($swap['status']==='removed'&&auth_user()['role']!=='admin')){http_response_code(404);view('errors/404');return;} $p=$this->pdo->prepare('SELECT * FROM swap_photos WHERE swap_id=? ORDER BY sort_order');$p->execute([$id]);$names=$this->pdo->prepare('SELECT id,public_name FROM users WHERE id IN (?,?)');$names->execute([(int)$swap['completion_partner_id'],(int)$swap['completion_requested_by']]);$names=array_column($names->fetchAll(),'public_name','id');$ratings=$this->pdo->prepare('SELECT r.*,u.public_name reviewer_name FROM ratings r JOIN users u ON u.id=r.reviewer_id WHERE r.swap_id=? ORDER BY r.created_at');$ratings->execute([$id]);$fav=$this->pdo->prepare('SELECT 1 FROM favorites WHERE user_id=? AND swap_id=?');$fav->execute([(int)auth_user()['id'],$id]);view('swaps/show',['title'=>$swap['title'],'isFavorite'=>(bool)$fav->fetchColumn(),'swap'=>$swap,'photos'=>$p->fetchAll(),'candidates'=>$swap['status']==='active'&&(int)$swap['owner_id']===(int)auth_user()['id']?SwapCompletionController::candidates($this->pdo,$swap):[],'isCandidate'=>$swap['status']==='active'&&in_array((int)auth_user()['id'],array_map(fn($c)=>(int)$c['id'],SwapCompletionController::candidates($this->pdo,$swap)),true),'names'=>$names,'ratings'=>$ratings->fetchAll()]);}public function create(){require_student();$cats=$this->pdo->query('SELECT * FROM swap_categories WHERE active=1')->fetchAll();view('swaps/create',['title'=>'Criar anúncio','categories'=>$cats]);}public function store()
    {
        require_student();
        csrf_validate();
        $old = [
            'title' => trim($_POST['title'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'category_id' => (int)($_POST['category_id'] ?? 0),
            'condition_state' => $_POST['condition_state'] ?? '',
            'desired_items' => trim($_POST['desired_items'] ?? ''),
        ];
        $categories = $this->pdo->query('SELECT * FROM swap_categories WHERE active=1')->fetchAll();
        $fail = function (string $error, string $logReason) use ($old, $categories) {
            error_log(sprintf('Publicar anúncio falhou: usuario=%d motivo=%s', auth_user()['id'], $logReason));
            view('swaps/create', ['title' => 'Criar anúncio', 'categories' => $categories, 'error' => $error, 'old' => $old]);
        };

        if (mb_strlen($old['title']) < 3) { $fail('O título precisa ter pelo menos 3 caracteres.', 'titulo curto'); return; }
        if (mb_strlen($old['title']) > 160) { $fail('O título pode ter no máximo 160 caracteres.', 'titulo longo'); return; }
        if (mb_strlen($old['description']) < 10) { $fail('A descrição precisa ter pelo menos 10 caracteres.', 'descricao curta'); return; }
        if (!in_array($old['condition_state'], ['Novo', 'Seminovo', 'Usado'], true)) { $fail('Escolha o estado de conservação.', 'estado invalido'); return; }
        if (!in_array($old['category_id'], array_map(fn($c) => (int)$c['id'], $categories), true)) { $fail('Escolha uma categoria.', 'categoria invalida'); return; }
        if (($photoError = self::photoError()) !== null) { $fail($photoError, 'foto: ' . $photoError); return; }

        try {
            $this->pdo->beginTransaction();
            $s = $this->pdo->prepare('INSERT INTO swaps(user_id,category_id,title,description,condition_state,desired_items,status,last_updated_at) VALUES(?,?,?,?,?,?,"active",NOW())');
            $s->execute([auth_user()['id'], $old['category_id'], $old['title'], $old['description'], $old['condition_state'], $old['desired_items']]);
            $swapId = (int)$this->pdo->lastInsertId();
            $dir = dirname(__DIR__, 2) . '/storage/uploads/swaps';
            if (!is_dir($dir) && !@mkdir($dir, 0750, true)) throw new RuntimeException('não foi possível criar a pasta de uploads ' . $dir);
            if (!is_writable($dir)) throw new RuntimeException('sem permissão de escrita em ' . $dir);
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $order = 0;
            foreach ($_FILES['photos']['name'] as $i => $name) {
                if ($_FILES['photos']['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
                $tmp = $_FILES['photos']['tmp_name'][$i];
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
                $safe = bin2hex(random_bytes(16)) . '.' . $ext[$mime];
                if (!move_uploaded_file($tmp, $dir . '/' . $safe)) throw new RuntimeException('falha ao mover ' . $name . ' para ' . $dir);
                $p = $this->pdo->prepare('INSERT INTO swap_photos(swap_id,storage_path,original_name,mime_type,sort_order) VALUES(?,?,?,?,?)');
                $p->execute([$swapId, 'swaps/' . $safe, $name, $mime, ++$order]);
            }
            $this->pdo->commit();
            redirect('?route=swap&id=' . $swapId);
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            $fail('Não foi possível publicar o anúncio por um erro no servidor. Avise a administração.', 'erro servidor: ' . $e->getMessage());
        }
    }

    private static function photoError(): ?string
    {
        $files = $_FILES['photos'] ?? null;
        if (!$files || !is_array($files['name'])) return 'Envie de uma a três fotos.';
        $count = count(array_filter($files['error'], fn($e) => $e !== UPLOAD_ERR_NO_FILE));
        if ($count < 1 || $count > 3) return 'Envie de uma a três fotos.';
        $maxMb = round(min(5 * 1024 * 1024, ini_bytes((string)ini_get('upload_max_filesize'))) / 1024 / 1024, 1);
        foreach ($files['error'] as $i => $err) {
            $name = $files['name'][$i];
            if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE || ($err === UPLOAD_ERR_OK && $files['size'][$i] > 5 * 1024 * 1024)) {
                return "A foto \"{$name}\" é grande demais (máximo {$maxMb} MB).";
            }
            if ($err !== UPLOAD_ERR_OK) return "Não foi possível receber a foto \"{$name}\". Tente de novo.";
            if ($err === UPLOAD_ERR_OK) {
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($files['tmp_name'][$i]);
                if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                    $hint = in_array($mime, ['image/heic', 'image/heif'], true) || preg_match('/\.hei[cf]$/i', $name)
                        ? ' Fotos HEIC do iPhone não são aceitas: no iPhone, vá em Ajustes > Câmera > Formatos > "Mais Compatível", ou tire um print da foto.'
                        : '';
                    return "A foto \"{$name}\" não está em um formato aceito (use JPG, PNG ou WebP).{$hint}";
                }
            }
        }
        return null;
    }

    /** Remove um anúncio: o dono remove o próprio; o admin remove qualquer um (com motivo, registrado na auditoria). */
    public function remove()
    {
        $me = require_auth();
        csrf_validate();
        $id = (int)($_POST['swap_id'] ?? 0);
        $s = $this->pdo->prepare('SELECT id,user_id,title,status FROM swaps WHERE id=?');
        $s->execute([$id]);
        $swap = $s->fetch();
        $isOwner = $swap && (int)$swap['user_id'] === (int)$me['id'];
        $isAdmin = $me['role'] === 'admin';
        if (!$swap || (!$isOwner && !$isAdmin)) { http_response_code(403); exit('Acesso negado.'); }

        if (!$isAdmin && $swap['status'] === 'completed') {
            $_SESSION['flash_error'] = 'Trocas concluídas não podem ser removidas.';
            redirect('?route=swap&id=' . $id);
        }
        $reason = trim($_POST['reason'] ?? '');
        if (!$isOwner && mb_strlen($reason) < 3) {
            $_SESSION['flash_error'] = 'Informe o motivo da remoção.';
            redirect('?route=swap&id=' . $id);
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare("UPDATE swaps SET status='removed' WHERE id=?")->execute([$id]);
            if ($isAdmin && !$isOwner) {
                $this->pdo->prepare("INSERT INTO admin_audit_logs(admin_id,action,target_type,target_id,justification,ip_address) VALUES(?,'swap_removed','swap',?,?,?)")
                    ->execute([$me['id'], $id, $reason, AccountSecurity::ip()]);
                $this->pdo->prepare("INSERT INTO notifications(user_id,type,title,message) VALUES(?,'swap_removed','Anúncio removido',?)")
                    ->execute([$swap['user_id'], 'Seu anúncio "' . $swap['title'] . '" foi removido pela administração. Motivo: ' . $reason]);
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            error_log('Swap remove failed: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Não foi possível remover o anúncio.';
            redirect('?route=swap&id=' . $id);
        }
        $_SESSION['flash'] = 'Anúncio "' . $swap['title'] . '" removido.';
        redirect($isAdmin && !$isOwner ? '?route=admin' : '?route=swaps&mine=1');
    }
}
