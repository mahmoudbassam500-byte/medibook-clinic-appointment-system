<?php

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();

$pageTitle = 'Notifications';
$userId = (int) $_SESSION['user_id'];

if (isPostRequest()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'mark_read') {
        $notificationId = (int) ($_POST['notification_id'] ?? 0);

        if ($notificationId > 0) {
            $markReadStmt = $pdo->prepare(
                'UPDATE notifications
                 SET is_read = 1
                 WHERE id = :notification_id
                   AND user_id = :user_id'
            );

            $markReadStmt->execute([
                'notification_id' => $notificationId,
                'user_id' => $userId,
            ]);

            setFlash(
                'success',
                'Notification was marked as read.'
            );
        }

        redirect('notifications.php');
    }

    if ($action === 'mark_all_read') {
        $markAllStmt = $pdo->prepare(
            'UPDATE notifications
             SET is_read = 1
             WHERE user_id = :user_id
               AND is_read = 0'
        );

        $markAllStmt->execute([
            'user_id' => $userId,
        ]);

        setFlash(
            'success',
            'All notifications were marked as read.'
        );

        redirect('notifications.php');
    }
}

$totalStmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM notifications
     WHERE user_id = :user_id'
);

$totalStmt->execute([
    'user_id' => $userId,
]);

$totalNotifications = (int) $totalStmt->fetchColumn();

$unreadStmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM notifications
     WHERE user_id = :user_id
       AND is_read = 0'
);

$unreadStmt->execute([
    'user_id' => $userId,
]);

$unreadNotifications = (int) $unreadStmt->fetchColumn();

$notificationsStmt = $pdo->prepare(
    'SELECT
        id,
        title,
        message,
        is_read,
        created_at
     FROM notifications
     WHERE user_id = :user_id
     ORDER BY created_at DESC'
);

$notificationsStmt->execute([
    'user_id' => $userId,
]);

$notifications = $notificationsStmt->fetchAll();

$dashboardPath = match ($_SESSION['user_role']) {
    'admin' => 'admin/dashboard.php',
    'doctor' => 'doctor/dashboard.php',
    default => 'patient/dashboard.php',
};

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">

    <div class="page-header">
        <div>
            <h1>Notifications</h1>

            <p>
                View appointment updates and important system messages.
            </p>
        </div>

        <a
            class="btn btn-light"
            href="<?= BASE_URL ?>/<?= e($dashboardPath) ?>"
        >
            Back to Dashboard
        </a>
    </div>

    <div class="grid grid-2 mb-3">

        <div class="card stat-card">
            <p class="stat-label">
                Total Notifications
            </p>

            <div class="stat-number">
                <?= $totalNotifications ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">
                Unread Notifications
            </p>

            <div class="stat-number">
                <?= $unreadNotifications ?>
            </div>
        </div>

    </div>

    <section class="card">

        <div class="card-header">
            <div>
                <h3>Your Notifications</h3>

                <p>
                    Notifications are ordered from newest to oldest.
                </p>
            </div>

            <?php if ($unreadNotifications > 0): ?>
                <form method="POST">

                    <input
                        type="hidden"
                        name="action"
                        value="mark_all_read"
                    >

                    <button
                        class="btn btn-primary btn-sm"
                        type="submit"
                    >
                        Mark All as Read
                    </button>

                </form>
            <?php endif; ?>
        </div>

        <?php if ($notifications): ?>

            <div class="table-wrapper">
                <table class="table">

                    <thead>
                        <tr>
                            <th>Notification</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($notifications as $notification): ?>

                            <tr>
                                <td>
                                    <strong>
                                        <?= e($notification['title']) ?>
                                    </strong>

                                    <br>

                                    <span class="text-muted">
                                        <?= e($notification['message']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= e(
                                        date(
                                            'M d, Y h:i A',
                                            strtotime(
                                                $notification['created_at']
                                            )
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <?php if ((int) $notification['is_read'] === 1): ?>

                                        <span class="badge badge-approved">
                                            Read
                                        </span>

                                    <?php else: ?>

                                        <span class="badge badge-pending">
                                            Unread
                                        </span>

                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ((int) $notification['is_read'] === 0): ?>

                                        <form method="POST">

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="mark_read"
                                            >

                                            <input
                                                type="hidden"
                                                name="notification_id"
                                                value="<?= (int) $notification['id'] ?>"
                                            >

                                            <button
                                                class="btn btn-light btn-sm"
                                                type="submit"
                                            >
                                                Mark as Read
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span class="text-muted">
                                            No action
                                        </span>

                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>
            </div>

        <?php else: ?>

            <div class="empty-state">
                <h3>No notifications yet</h3>

                <p>
                    Appointment updates and system messages will appear here.
                </p>
            </div>

        <?php endif; ?>

    </section>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>