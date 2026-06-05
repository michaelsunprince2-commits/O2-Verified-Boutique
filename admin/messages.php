<?php
require_once __DIR__ . '/../includes/db.php';
require_admin();

$pdo = db();
$notice = '';
$error = '';
$filter = trim($_GET['status'] ?? 'active');
$selectedId = (int) ($_GET['id'] ?? 0);
$messages = [];
$selectedMessage = null;
$replies = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    if (!$pdo) {
        $error = 'Database is not connected.';
    } else {
        $action = $_POST['action'] ?? '';
        $messageId = (int) ($_POST['message_id'] ?? 0);

        try {
            if ($action === 'mark_read' && $messageId > 0) {
                $pdo->prepare('UPDATE messages SET status = "Read" WHERE id = :id')->execute(['id' => $messageId]);
                $notice = 'Message marked as read.';
            } elseif ($action === 'mark_unread' && $messageId > 0) {
                $pdo->prepare('UPDATE messages SET status = "Unread" WHERE id = :id')->execute(['id' => $messageId]);
                $notice = 'Message marked as unread.';
            } elseif ($action === 'archive' && $messageId > 0) {
                $pdo->prepare('UPDATE messages SET status = "Archived", archived_at = NOW() WHERE id = :id')->execute(['id' => $messageId]);
                $notice = 'Message archived.';
            } elseif ($action === 'restore' && $messageId > 0) {
                $pdo->prepare('UPDATE messages SET status = "Read", archived_at = NULL WHERE id = :id')->execute(['id' => $messageId]);
                $notice = 'Message restored.';
            } elseif ($action === 'delete' && $messageId > 0) {
                $pdo->prepare('DELETE FROM messages WHERE id = :id')->execute(['id' => $messageId]);
                $notice = 'Message deleted.';
                $selectedId = 0;
            } elseif ($action === 'reply' && $messageId > 0) {
                $reply = trim($_POST['reply'] ?? '');
                $stmt = $pdo->prepare('SELECT * FROM messages WHERE id = :id');
                $stmt->execute(['id' => $messageId]);
                $message = $stmt->fetch();

                if (!$message || $reply === '') {
                    $error = 'Choose a message and write a reply.';
                } else {
                    $subject = 'Reply from O2 VERIFIED BOUTIQUE';
                    $sent = send_email($message['email'], $subject, $reply, STORE_EMAIL);
                    $replyStmt = $pdo->prepare('INSERT INTO message_replies (message_id, admin_id, reply, sent_to) VALUES (:message_id, :admin_id, :reply, :sent_to)');
                    $replyStmt->execute([
                        'message_id' => $messageId,
                        'admin_id' => current_user()['id'] ?? null,
                        'reply' => $reply,
                        'sent_to' => $message['email'],
                    ]);
                    $pdo->prepare('UPDATE messages SET status = "Replied", replied_at = NOW() WHERE id = :id')->execute(['id' => $messageId]);
                    queue_notification(0, 'email', $message['email'], $subject, $reply, $sent ? 'Sent' : 'Pending');
                    $notice = $sent ? 'Reply sent and logged.' : 'Reply logged. Server mail is not configured, so it is pending.';
                    $selectedId = $messageId;
                }
            }
        } catch (PDOException) {
            $error = 'Message management tables are not ready. Import database/professional-upgrade.sql.';
        }
    }
}

if ($pdo) {
    try {
        $where = match ($filter) {
            'unread' => 'WHERE status = "Unread"',
            'replied' => 'WHERE status = "Replied"',
            'archived' => 'WHERE status = "Archived"',
            default => 'WHERE status <> "Archived"',
        };
        $messages = $pdo->query('SELECT * FROM messages ' . $where . ' ORDER BY created_at DESC')->fetchAll();

        if ($selectedId > 0) {
            $stmt = $pdo->prepare('SELECT * FROM messages WHERE id = :id');
            $stmt->execute(['id' => $selectedId]);
            $selectedMessage = $stmt->fetch() ?: null;

            $replyStmt = $pdo->prepare('SELECT * FROM message_replies WHERE message_id = :id ORDER BY created_at DESC');
            $replyStmt->execute(['id' => $selectedId]);
            $replies = $replyStmt->fetchAll();
        }
    } catch (PDOException) {
        $error = $error ?: 'Message management tables are not ready. Import database/professional-upgrade.sql.';
    }
}

$pageTitle = 'Message Management';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-intro compact">
    <p class="eyebrow">Admin</p>
    <h1>Messages</h1>
    <p>Read, reply, archive, restore, or delete customer support messages.</p>
</section>

<section class="toolbar">
    <div class="filter-tabs">
        <a class="<?= $filter === 'active' ? 'active' : '' ?>" href="messages.php?status=active">Active</a>
        <a class="<?= $filter === 'unread' ? 'active' : '' ?>" href="messages.php?status=unread">Unread</a>
        <a class="<?= $filter === 'replied' ? 'active' : '' ?>" href="messages.php?status=replied">Replied</a>
        <a class="<?= $filter === 'archived' ? 'active' : '' ?>" href="messages.php?status=archived">Archived</a>
    </div>
</section>

<section class="admin-grid">
    <?php if ($notice): ?><div class="notice success admin-wide"><?= e($notice) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="notice error admin-wide"><?= e($error) ?></div><?php endif; ?>
    <div class="admin-panel">
        <h2>Inbox</h2>
        <?php if (!$messages): ?><p class="empty-state">No messages in this view.</p><?php endif; ?>
        <?php foreach ($messages as $message): ?>
            <article class="message-row <?= (int) $message['id'] === $selectedId ? 'active' : '' ?>">
                <a href="messages.php?status=<?= e($filter) ?>&id=<?= (int) $message['id'] ?>">
                    <strong><?= e($message['name']) ?></strong>
                    <span><?= e($message['status']) ?> · <?= e(date('M j, Y g:ia', strtotime($message['created_at']))) ?></span>
                    <p><?= e(substr($message['message'], 0, 130)) ?></p>
                </a>
            </article>
        <?php endforeach; ?>
    </div>

    <aside class="admin-panel">
        <h2>Message detail</h2>
        <?php if (!$selectedMessage): ?>
            <p class="empty-state">Select a message to manage it.</p>
        <?php else: ?>
            <p><strong><?= e($selectedMessage['name']) ?></strong></p>
            <p><?= e($selectedMessage['email']) ?></p>
            <div class="notice"><?= e($selectedMessage['message']) ?></div>
            <div class="message-actions">
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="message_id" value="<?= (int) $selectedMessage['id'] ?>">
                    <input type="hidden" name="action" value="<?= $selectedMessage['status'] === 'Unread' ? 'mark_read' : 'mark_unread' ?>">
                    <button class="btn secondary" type="submit"><?= $selectedMessage['status'] === 'Unread' ? 'Mark read' : 'Mark unread' ?></button>
                </form>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="message_id" value="<?= (int) $selectedMessage['id'] ?>">
                    <input type="hidden" name="action" value="<?= $selectedMessage['status'] === 'Archived' ? 'restore' : 'archive' ?>">
                    <button class="btn secondary" type="submit"><?= $selectedMessage['status'] === 'Archived' ? 'Restore' : 'Archive' ?></button>
                </form>
                <form method="post" onsubmit="return confirm('Delete this message permanently?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="message_id" value="<?= (int) $selectedMessage['id'] ?>">
                    <input type="hidden" name="action" value="delete">
                    <button class="btn secondary danger" type="submit">Delete</button>
                </form>
            </div>
            <form class="panel-form reply-box" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="message_id" value="<?= (int) $selectedMessage['id'] ?>">
                <input type="hidden" name="action" value="reply">
                <label>Reply <textarea name="reply" required></textarea></label>
                <button class="btn primary" type="submit">Send reply</button>
            </form>
            <h3>Reply history</h3>
            <?php if (!$replies): ?><p class="hint">No replies have been logged yet.</p><?php endif; ?>
            <?php foreach ($replies as $reply): ?>
                <div class="message-preview">
                    <strong><?= e(date('M j, Y g:ia', strtotime($reply['created_at']))) ?> · <?= e($reply['sent_to']) ?></strong>
                    <p><?= e($reply['reply']) ?></p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </aside>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
