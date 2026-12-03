<?php
/** Admin: lista, responde e muda o status dos chamados de suporte. */
class AdminSupportController
{
    private PDO $pdo;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function index()
    {
        require_role(['admin']);
        $filter = $_GET['status'] ?? 'pending';
        $where = match ($filter) {
            'all' => '1=1',
            'resolved', 'closed', 'open', 'in_review' => 't.status=' . $this->pdo->quote($filter),
            default => "t.status IN ('open','in_review')",
        };
        $tickets = $this->pdo->query("SELECT t.*, u.full_name, u.email,
              (SELECT COUNT(*) FROM support_responses r WHERE r.ticket_id=t.id) responses,
              (SELECT u2.role FROM support_responses r JOIN users u2 ON u2.id=r.responder_id WHERE r.ticket_id=t.id ORDER BY r.created_at DESC, r.id DESC LIMIT 1) last_role
            FROM support_tickets t JOIN users u ON u.id=t.user_id WHERE $where ORDER BY t.status='open' DESC, t.updated_at DESC LIMIT 200")->fetchAll();
        $counts = $this->pdo->query('SELECT status, COUNT(*) n FROM support_tickets GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
        view('admin/support', ['title' => 'Chamados de suporte', 'tickets' => $tickets, 'filter' => $filter, 'counts' => $counts]);
    }

    public function show()
    {
        require_role(['admin']);
        $ticket = SupportController::ticket($this->pdo, (int)($_GET['id'] ?? 0));
        if (!$ticket) { http_response_code(404); view('errors/404'); return; }
        view('admin/support-ticket', ['title' => 'Chamado #' . $ticket['id'], 'ticket' => $ticket]);
    }

    public function reply()
    {
        $me = require_role(['admin']);
        csrf_validate();
        $id = (int)($_POST['ticket_id'] ?? 0);
        $ticket = SupportController::ticket($this->pdo, $id);
        if (!$ticket) { http_response_code(404); view('errors/404'); return; }
        $body = trim($_POST['body'] ?? '');
        $status = $_POST['status'] ?? 'in_review';
        if (!isset(SupportController::STATUS[$status])) $status = 'in_review';
        if (mb_strlen($body) < 2) { $_SESSION['flash_error'] = 'Escreva a resposta.'; redirect('?route=admin/support/ticket&id=' . $id); }

        $this->pdo->prepare('INSERT INTO support_responses(ticket_id,responder_id,body) VALUES(?,?,?)')->execute([$id, $me['id'], $body]);
        $this->pdo->prepare('UPDATE support_tickets SET status=?, updated_at=NOW() WHERE id=?')->execute([$status, $id]);
        Notifier::send($this->pdo, (int)$ticket['user_id'], 'support', 'O suporte respondeu seu chamado', '"' . $ticket['title'] . '" — situação: ' . SupportController::STATUS[$status] . '.', '?route=support&id=' . $id);
        $_SESSION['flash'] = 'Resposta enviada. Situação: ' . SupportController::STATUS[$status] . '.';
        redirect('?route=admin/support/ticket&id=' . $id);
    }

    public function setStatus()
    {
        require_role(['admin']);
        csrf_validate();
        $id = (int)($_POST['ticket_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if (!isset(SupportController::STATUS[$status])) { http_response_code(400); exit('Situação inválida.'); }
        $this->pdo->prepare('UPDATE support_tickets SET status=?, updated_at=NOW() WHERE id=?')->execute([$status, $id]);
        $_SESSION['flash'] = 'Chamado #' . $id . ' marcado como ' . SupportController::STATUS[$status] . '.';
        redirect('?route=admin/support/ticket&id=' . $id);
    }
}
