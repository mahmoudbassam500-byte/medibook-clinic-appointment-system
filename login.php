<?php

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$pageTitle = 'Login';
$errors = [];

if (isPostRequest()) {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($email === '') {
        $errors['email'] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if ($password === '') {
        $errors['password'] = 'Password is required.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'SELECT id, full_name, email, password, role, status
             FROM users
             WHERE email = :email
             LIMIT 1'
        );

        $stmt->execute([
            'email' => $email,
        ]);

        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $errors['general'] = 'Email address or password is incorrect.';
        } elseif ($user['status'] !== 'active') {
            $errors['general'] = 'Your account is currently inactive.';
        } else {
            session_regenerate_id(true);

            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];

            setFlash(
                'success',
                'Welcome back, ' . $user['full_name'] . '.'
            );

            if ($user['role'] === 'admin') {
                redirect('admin/dashboard.php');
            }

            if ($user['role'] === 'doctor') {
                redirect('doctor/dashboard.php');
            }

            redirect('patient/dashboard.php');
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">

        <h1>Login to MediBook</h1>

        <p>
            Enter your email address and password to access your account.
        </p>

        <?php if (isset($errors['general'])): ?>
            <div class="alert alert-error">
                <?= e($errors['general']) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= BASE_URL ?>/login.php">

            <div class="form-group">
                <label class="form-label" for="email">
                    Email Address
                </label>

                <input
                    class="form-control"
                    type="email"
                    id="email"
                    name="email"
                    value="<?= old('email') ?>"
                    placeholder="Enter your email address"
                    autocomplete="email"
                >

                <?php if (isset($errors['email'])): ?>
                    <span class="form-error">
                        <?= e($errors['email']) ?>
                    </span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">
                    Password
                </label>

                <input
                    class="form-control"
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                >

                <?php if (isset($errors['password'])): ?>
                    <span class="form-error">
                        <?= e($errors['password']) ?>
                    </span>
                <?php endif; ?>
            </div>

            <button class="btn btn-primary btn-block" type="submit">
                Login
            </button>

        </form>

        <div class="auth-footer">
            Do not have an account?

            <a href="<?= BASE_URL ?>/register.php">
                Create one here
            </a>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>