<?php

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$pageTitle = 'Create Account';
$errors = [];

if (isPostRequest()) {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $dateOfBirth = trim($_POST['date_of_birth'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($fullName === '') {
        $errors['full_name'] = 'Full name is required.';
    } elseif (strlen($fullName) < 3) {
        $errors['full_name'] = 'Full name must contain at least 3 characters.';
    }

    if ($email === '') {
        $errors['email'] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if ($phone === '') {
        $errors['phone'] = 'Phone number is required.';
    } elseif (strlen($phone) < 7) {
        $errors['phone'] = 'Please enter a valid phone number.';
    }

    if ($dateOfBirth === '') {
        $errors['date_of_birth'] = 'Date of birth is required.';
    } elseif ($dateOfBirth > date('Y-m-d')) {
        $errors['date_of_birth'] = 'Date of birth cannot be in the future.';
    }

    if (!in_array($gender, ['male', 'female'], true)) {
        $errors['gender'] = 'Please select your gender.';
    }

    if ($address === '') {
        $errors['address'] = 'Address is required.';
    }

    if ($password === '') {
        $errors['password'] = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors['password'] = 'Password must contain at least 6 characters.';
    }

    if ($confirmPassword === '') {
        $errors['confirm_password'] = 'Please confirm your password.';
    } elseif ($password !== $confirmPassword) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    if (!isset($errors['email'])) {
        $checkEmail = $pdo->prepare(
            'SELECT id FROM users WHERE email = :email LIMIT 1'
        );

        $checkEmail->execute([
            'email' => $email,
        ]);

        if ($checkEmail->fetch()) {
            $errors['email'] = 'This email address is already registered.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $insertUser = $pdo->prepare(
                'INSERT INTO users
                    (full_name, email, password, phone, role, status)
                 VALUES
                    (:full_name, :email, :password, :phone, :role, :status)'
            );

            $insertUser->execute([
                'full_name' => $fullName,
                'email' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'phone' => $phone,
                'role' => 'patient',
                'status' => 'active',
            ]);

            $userId = (int) $pdo->lastInsertId();

            $insertPatient = $pdo->prepare(
                'INSERT INTO patients
                    (user_id, date_of_birth, gender, address)
                 VALUES
                    (:user_id, :date_of_birth, :gender, :address)'
            );

            $insertPatient->execute([
                'user_id' => $userId,
                'date_of_birth' => $dateOfBirth,
                'gender' => $gender,
                'address' => $address,
            ]);

            $pdo->commit();

            setFlash(
                'success',
                'Your patient account was created successfully. You can now log in.'
            );

            redirect('login.php');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors['general'] =
                'Account creation failed. Please try again.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">

        <h1>Create Patient Account</h1>

        <p>
            Enter your information to start booking clinic appointments.
        </p>

        <?php if (isset($errors['general'])): ?>
            <div class="alert alert-error">
                <?= e($errors['general']) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= BASE_URL ?>/register.php">

            <div class="form-group">
                <label class="form-label" for="full_name">
                    Full Name
                </label>

                <input
                    class="form-control"
                    type="text"
                    id="full_name"
                    name="full_name"
                    value="<?= old('full_name') ?>"
                    placeholder="Enter your full name"
                >

                <?php if (isset($errors['full_name'])): ?>
                    <span class="form-error">
                        <?= e($errors['full_name']) ?>
                    </span>
                <?php endif; ?>
            </div>

            <div class="form-row">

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
                        placeholder="example@email.com"
                    >

                    <?php if (isset($errors['email'])): ?>
                        <span class="form-error">
                            <?= e($errors['email']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone">
                        Phone Number
                    </label>

                    <input
                        class="form-control"
                        type="text"
                        id="phone"
                        name="phone"
                        value="<?= old('phone') ?>"
                        placeholder="Enter your phone number"
                    >

                    <?php if (isset($errors['phone'])): ?>
                        <span class="form-error">
                            <?= e($errors['phone']) ?>
                        </span>
                    <?php endif; ?>
                </div>

            </div>

            <div class="form-row">

                <div class="form-group">
                    <label class="form-label" for="date_of_birth">
                        Date of Birth
                    </label>

                    <input
                        class="form-control"
                        type="date"
                        id="date_of_birth"
                        name="date_of_birth"
                        value="<?= old('date_of_birth') ?>"
                        max="<?= date('Y-m-d') ?>"
                    >

                    <?php if (isset($errors['date_of_birth'])): ?>
                        <span class="form-error">
                            <?= e($errors['date_of_birth']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label" for="gender">
                        Gender
                    </label>

                    <select
                        class="form-control"
                        id="gender"
                        name="gender"
                    >
                        <option value="">Select gender</option>

                        <option
                            value="male"
                            <?= ($_POST['gender'] ?? '') === 'male'
                                ? 'selected'
                                : '' ?>
                        >
                            Male
                        </option>

                        <option
                            value="female"
                            <?= ($_POST['gender'] ?? '') === 'female'
                                ? 'selected'
                                : '' ?>
                        >
                            Female
                        </option>
                    </select>

                    <?php if (isset($errors['gender'])): ?>
                        <span class="form-error">
                            <?= e($errors['gender']) ?>
                        </span>
                    <?php endif; ?>
                </div>

            </div>

            <div class="form-group">
                <label class="form-label" for="address">
                    Address
                </label>

                <input
                    class="form-control"
                    type="text"
                    id="address"
                    name="address"
                    value="<?= old('address') ?>"
                    placeholder="Enter your address"
                >

                <?php if (isset($errors['address'])): ?>
                    <span class="form-error">
                        <?= e($errors['address']) ?>
                    </span>
                <?php endif; ?>
            </div>

            <div class="form-row">

                <div class="form-group">
                    <label class="form-label" for="password">
                        Password
                    </label>

                    <input
                        class="form-control"
                        type="password"
                        id="password"
                        name="password"
                        placeholder="At least 6 characters"
                    >

                    <?php if (isset($errors['password'])): ?>
                        <span class="form-error">
                            <?= e($errors['password']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label" for="confirm_password">
                        Confirm Password
                    </label>

                    <input
                        class="form-control"
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        placeholder="Repeat your password"
                    >

                    <?php if (isset($errors['confirm_password'])): ?>
                        <span class="form-error">
                            <?= e($errors['confirm_password']) ?>
                        </span>
                    <?php endif; ?>
                </div>

            </div>

            <button class="btn btn-primary btn-block" type="submit">
                Create Account
            </button>

        </form>

        <div class="auth-footer">
            Already have an account?

            <a href="<?= BASE_URL ?>/login.php">
                Login here
            </a>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>