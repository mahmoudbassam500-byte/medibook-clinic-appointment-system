<?php

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Admin Account Setup';

$adminName = 'Mahmoud Bassam Al-Qadi';
$adminEmail = 'admin@medibook.com';
$adminPassword = 'Admin@123';
$message = '';
$messageType = 'success';

try {
    $checkAdmin = $pdo->prepare(
        'SELECT id, role
         FROM users
         WHERE email = :email
         LIMIT 1'
    );

    $checkAdmin->execute([
        'email' => $adminEmail,
    ]);

    $existingUser = $checkAdmin->fetch();

    if ($existingUser) {
        if ($existingUser['role'] === 'admin') {
            $message = 'The administrator account already exists.';
        } else {
            $messageType = 'error';
            $message = 'This email is already used by a non-admin account.';
        }
    } else {
        $pdo->beginTransaction();

        $insertUser = $pdo->prepare(
            'INSERT INTO users
                (full_name, email, password, phone, role, status)
             VALUES
                (:full_name, :email, :password, :phone, :role, :status)'
        );

        $insertUser->execute([
            'full_name' => $adminName,
            'email' => $adminEmail,
            'password' => password_hash(
                $adminPassword,
                PASSWORD_DEFAULT
            ),
            'phone' => '0593024722',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $adminUserId = (int) $pdo->lastInsertId();

        $insertAdmin = $pdo->prepare(
            'INSERT INTO admins
                (user_id, permission_level)
             VALUES
                (:user_id, :permission_level)'
        );

        $insertAdmin->execute([
            'user_id' => $adminUserId,
            'permission_level' => 'Full Access',
        ]);

        $pdo->commit();

        $message = 'The administrator account was created successfully.';
    }
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $messageType = 'error';
    $message = 'The administrator account could not be created.';
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">

        <h1>Administrator Account Setup</h1>

        <p>
            This page creates the main administrator account for MediBook.
        </p>

        <div class="alert alert-<?= e($messageType) ?>">
            <?= e($message) ?>
        </div>

        <?php if ($messageType === 'success'): ?>

            <div class="card">
                <p>
                    <strong>Administrator Name:</strong>
                    <?= e($adminName) ?>
                </p>

                <p class="mt-1">
                    <strong>Email:</strong>
                    <?= e($adminEmail) ?>
                </p>

                <p class="mt-1">
                    <strong>Password:</strong>
                    <?= e($adminPassword) ?>
                </p>
            </div>

            <a
                class="btn btn-primary btn-block mt-2"
                href="<?= BASE_URL ?>/login.php"
            >
                Go to Login
            </a>

        <?php endif; ?>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>