<?php
/** Avisos do site (sininho no topo) e contagem de mensagens não lidas. */
class Notifier
{
    public static function send(PDO $pdo, int $userId, string $type, string $title, string $message, ?string $link = null): void
    {
        $pdo->prepare('INSERT INTO notifications(user_id,type,title,message,link) VALUES(?,?,?,?,?)')
            ->execute([$userId, $type, mb_substr($title, 0, 160), $message, $link]);
    }

    /** Avisa todas as contas ativas de um perfil (ex.: todos os admins ou toda a direção). */
    public static function sendToRole(PDO $pdo, string $role, string $type, string $title, string $message, ?string $link = null): void
    {
        $s = $pdo->prepare("SELECT id FROM users WHERE role=? AND status='active'");
        $s->execute([$role]);
        foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $id) self::send($pdo, (int)$id, $type, $title, $message, $link);
    }

    public static function unreadCount(PDO $pdo, int $userId): int
    {
        $s = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND read_at IS NULL');
        $s->execute([$userId]);
        return (int)$s->fetchColumn();
    }

    /** Mensagens de chat que chegaram depois da última leitura de cada conversa. */
    public static function unreadMessages(PDO $pdo, int $userId): int
    {
        $s = $pdo->prepare('SELECT COUNT(*) FROM messages m JOIN conversation_participants me ON me.conversation_id=m.conversation_id AND me.user_id=?
            WHERE m.sender_id<>? AND m.deleted_for_everyone_at IS NULL AND m.created_at > COALESCE(me.last_read_at, "1970-01-01")');
        $s->execute([$userId, $userId]);
        return (int)$s->fetchColumn();
    }
}
