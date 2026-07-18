<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

$pageTitle = 'Manage Doctors';
$errors = [];
$editDoctor = null;

$departmentsStmt = $pdo->query(
    'SELECT id, department_name
     FROM departments
     ORDER BY department_name ASC'
);

$departments = $departmentsStmt->fetchAll();

if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];

    $editStmt = $pdo->prepare(
        'SELECT
            d.id AS doctor_id,
            d.user_id,
            d.department_id,
            d.specialization,
            d.license_number,
            d.bio,
            u.full_name,
            u.email,
            u.phone,
            u.status
         FROM doctors d
         INNER JOIN users u ON u.id = d.user_id
         WHERE d.id = :doctor_id
         LIMIT 1'
    );

    $editStmt->execute([
        'doctor_id' => $editId,
    ]);

    $editDoctor = $editStmt->fetch();

    if (!$editDoctor) {
        setFlash('error', 'Doctor record was not found.');
        redirect('admin/doctors.php');
    }
}

if (isPostRequest()) {
    $action = $_POST['action'] ?? '';

    if (in_array($action, ['create', 'update'], true)) {
        $doctorId = (int) ($_POST['doctor_id'] ?? 0);
        $fullName = trim($_POST['full_name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $phone = trim($_POST['phone'] ?? '');
        $departmentId = (int) ($_POST['department_id'] ?? 0);
        $specialization = trim($_POST['specialization'] ?? '');
        $licenseNumber = trim($_POST['license_number'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($fullName === '' || strlen($fullName) < 3) {
            $errors['full_name'] =
                'Doctor name must contain at least 3 characters.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] =
                'Please enter a valid email address.';
        }

        if ($phone === '' || strlen($phone) < 7) {
            $errors['phone'] =
                'Please enter a valid phone number.';
        }

        if ($departmentId <= 0) {
            $errors['department_id'] =
                'Please select a medical department.';
        }

        if ($specialization === '') {
            $errors['specialization'] =
                'Specialization is required.';
        }

        if ($action === 'create' && strlen($password) < 6) {
            $errors['password'] =
                'Password must contain at least 6 characters.';
        }

        if (
            $action === 'update' &&
            $password !== '' &&
            strlen($password) < 6
        ) {
            $errors['password'] =
                'New password must contain at least 6 characters.';
        }

        if (!isset($errors['department_id'])) {
            $departmentCheck = $pdo->prepare(
                'SELECT id
                 FROM departments
                 WHERE id = :department_id
                 LIMIT 1'
            );

            $departmentCheck->execute([
                'department_id' => $departmentId,
            ]);

            if (!$departmentCheck->fetch()) {
                $errors['department_id'] =
                    'The selected department does not exist.';
            }
        }

        if (!isset($errors['email'])) {
            if ($action === 'update') {
                $emailCheck = $pdo->prepare(
                    'SELECT u.id
                     FROM users u
                     INNER JOIN doctors d ON d.user_id = u.id
                     WHERE u.email = :email
                       AND d.id != :doctor_id
                     LIMIT 1'
                );

                $emailCheck->execute([
                    'email' => $email,
                    'doctor_id' => $doctorId,
                ]);
            } else {
                $emailCheck = $pdo->prepare(
                    'SELECT id
                     FROM users
                     WHERE email = :email
                     LIMIT 1'
                );

                $emailCheck->execute([
                    'email' => $email,
                ]);
            }

            if ($emailCheck->fetch()) {
                $errors['email'] =
                    'This email address is already registered.';
            }
        }

        if (!$errors) {
            try {
                $pdo->beginTransaction();

                if ($action === 'create') {
                    $insertUser = $pdo->prepare(
                        'INSERT INTO users
                            (
                                full_name,
                                email,
                                password,
                                phone,
                                role,
                                status
                            )
                         VALUES
                            (
                                :full_name,
                                :email,
                                :password,
                                :phone,
                                :role,
                                :status
                            )'
                    );

                    $insertUser->execute([
                        'full_name' => $fullName,
                        'email' => $email,
                        'password' => password_hash(
                            $password,
                            PASSWORD_DEFAULT
                        ),
                        'phone' => $phone,
                        'role' => 'doctor',
                        'status' => 'active',
                    ]);

                    $userId = (int) $pdo->lastInsertId();

                    $insertDoctor = $pdo->prepare(
                        'INSERT INTO doctors
                            (
                                user_id,
                                department_id,
                                specialization,
                                license_number,
                                bio
                            )
                         VALUES
                            (
                                :user_id,
                                :department_id,
                                :specialization,
                                :license_number,
                                :bio
                            )'
                    );

                    $insertDoctor->execute([
                        'user_id' => $userId,
                        'department_id' => $departmentId,
                        'specialization' => $specialization,
                        'license_number' =>
                            $licenseNumber !== ''
                                ? $licenseNumber
                                : null,
                        'bio' => $bio !== '' ? $bio : null,
                    ]);

                    $successMessage =
                        'Doctor account was created successfully.';
                } else {
                    $doctorCheck = $pdo->prepare(
                        'SELECT user_id
                         FROM doctors
                         WHERE id = :doctor_id
                         LIMIT 1'
                    );

                    $doctorCheck->execute([
                        'doctor_id' => $doctorId,
                    ]);

                    $doctorRecord = $doctorCheck->fetch();

                    if (!$doctorRecord) {
                        throw new RuntimeException(
                            'Doctor record was not found.'
                        );
                    }

                    $userId = (int) $doctorRecord['user_id'];

                    if ($password !== '') {
                        $updateUser = $pdo->prepare(
                            'UPDATE users
                             SET
                                full_name = :full_name,
                                email = :email,
                                phone = :phone,
                                password = :password
                             WHERE id = :user_id'
                        );

                        $updateUser->execute([
                            'full_name' => $fullName,
                            'email' => $email,
                            'phone' => $phone,
                            'password' => password_hash(
                                $password,
                                PASSWORD_DEFAULT
                            ),
                            'user_id' => $userId,
                        ]);
                    } else {
                        $updateUser = $pdo->prepare(
                            'UPDATE users
                             SET
                                full_name = :full_name,
                                email = :email,
                                phone = :phone
                             WHERE id = :user_id'
                        );

                        $updateUser->execute([
                            'full_name' => $fullName,
                            'email' => $email,
                            'phone' => $phone,
                            'user_id' => $userId,
                        ]);
                    }

                    $updateDoctor = $pdo->prepare(
                        'UPDATE doctors
                         SET
                            department_id = :department_id,
                            specialization = :specialization,
                            license_number = :license_number,
                            bio = :bio
                         WHERE id = :doctor_id'
                    );

                    $updateDoctor->execute([
                        'department_id' => $departmentId,
                        'specialization' => $specialization,
                        'license_number' =>
                            $licenseNumber !== ''
                                ? $licenseNumber
                                : null,
                        'bio' => $bio !== '' ? $bio : null,
                        'doctor_id' => $doctorId,
                    ]);

                    $successMessage =
                        'Doctor information was updated successfully.';
                }

                $pdo->commit();

                setFlash('success', $successMessage);
                redirect('admin/doctors.php');
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $errors['general'] =
                    'The doctor information could not be saved.';
            }
        }
    }

    if ($action === 'toggle_status') {
        $doctorId = (int) ($_POST['doctor_id'] ?? 0);

        $doctorStmt = $pdo->prepare(
            'SELECT u.id AS user_id, u.status
             FROM doctors d
             INNER JOIN users u ON u.id = d.user_id
             WHERE d.id = :doctor_id
             LIMIT 1'
        );

        $doctorStmt->execute([
            'doctor_id' => $doctorId,
        ]);

        $doctor = $doctorStmt->fetch();

        if ($doctor) {
            $newStatus =
                $doctor['status'] === 'active'
                    ? 'inactive'
                    : 'active';

            $statusStmt = $pdo->prepare(
                'UPDATE users
                 SET status = :status
                 WHERE id = :user_id'
            );

            $statusStmt->execute([
                'status' => $newStatus,
                'user_id' => $doctor['user_id'],
            ]);

            setFlash(
                'success',
                'Doctor status was updated successfully.'
            );
        } else {
            setFlash('error', 'Doctor record was not found.');
        }

        redirect('admin/doctors.php');
    }

    if ($action === 'delete') {
        $doctorId = (int) ($_POST['doctor_id'] ?? 0);

        $doctorStmt = $pdo->prepare(
            'SELECT
                d.user_id,
                COUNT(a.id) AS appointment_count
             FROM doctors d
             LEFT JOIN appointments a ON a.doctor_id = d.id
             WHERE d.id = :doctor_id
             GROUP BY d.id, d.user_id
             LIMIT 1'
        );

        $doctorStmt->execute([
            'doctor_id' => $doctorId,
        ]);

        $doctor = $doctorStmt->fetch();

        if (!$doctor) {
            setFlash('error', 'Doctor record was not found.');
        } elseif ((int) $doctor['appointment_count'] > 0) {
            setFlash(
                'error',
                'This doctor cannot be deleted because appointment records exist.'
            );
        } else {
            $deleteUser = $pdo->prepare(
                'DELETE FROM users
                 WHERE id = :user_id'
            );

            $deleteUser->execute([
                'user_id' => $doctor['user_id'],
            ]);

            setFlash(
                'success',
                'Doctor account was deleted successfully.'
            );
        }

        redirect('admin/doctors.php');
    }
}

$doctorsStmt = $pdo->query(
    'SELECT
        d.id AS doctor_id,
        d.specialization,
        d.license_number,
        d.bio,
        u.full_name,
        u.email,
        u.phone,
        u.status,
        dep.department_name,
        COUNT(DISTINCT s.id) AS schedule_count,
        COUNT(DISTINCT a.id) AS appointment_count
     FROM doctors d
     INNER JOIN users u ON u.id = d.user_id
     INNER JOIN departments dep ON dep.id = d.department_id
     LEFT JOIN schedules s ON s.doctor_id = d.id
     LEFT JOIN appointments a ON a.doctor_id = d.id
     GROUP BY
        d.id,
        d.specialization,
        d.license_number,
        d.bio,
        u.full_name,
        u.email,
        u.phone,
        u.status,
        dep.department_name
     ORDER BY d.id DESC'
);

$doctors = $doctorsStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';

$formDoctor = $editDoctor ?? [];
?>

<div class="container">

    <div class="page-header">
        <div>
            <h1>Manage Doctors</h1>

            <p>
                Add, edit, activate, deactivate, or delete clinic doctors.
            </p>
        </div>

        <a
            class="btn btn-light"
            href="<?= BASE_URL ?>/admin/dashboard.php"
        >
            Back to Dashboard
        </a>
    </div>

    <section class="card mb-3">

        <div class="card-header">
            <div>
                <h3>
                    <?= $editDoctor
                        ? 'Edit Doctor'
                        : 'Add New Doctor' ?>
                </h3>

                <p>
                    Enter the doctor account and medical information.
                </p>
            </div>

            <?php if ($editDoctor): ?>
                <a
                    class="btn btn-light btn-sm"
                    href="<?= BASE_URL ?>/admin/doctors.php"
                >
                    Cancel Edit
                </a>
            <?php endif; ?>
        </div>

        <?php if (isset($errors['general'])): ?>
            <div class="alert alert-error">
                <?= e($errors['general']) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="action"
                value="<?= $editDoctor ? 'update' : 'create' ?>"
            >

            <input
                type="hidden"
                name="doctor_id"
                value="<?= (int) ($formDoctor['doctor_id'] ?? 0) ?>"
            >

            <div class="form-row">

                <div class="form-group">
                    <label class="form-label" for="full_name">
                        Doctor Full Name
                    </label>

                    <input
                        class="form-control"
                        type="text"
                        id="full_name"
                        name="full_name"
                        value="<?= e(
                            $_POST['full_name']
                            ?? $formDoctor['full_name']
                            ?? ''
                        ) ?>"
                        placeholder="Enter doctor full name"
                    >

                    <?php if (isset($errors['full_name'])): ?>
                        <span class="form-error">
                            <?= e($errors['full_name']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">
                        Email Address
                    </label>

                    <input
                        class="form-control"
                        type="email"
                        id="email"
                        name="email"
                        value="<?= e(
                            $_POST['email']
                            ?? $formDoctor['email']
                            ?? ''
                        ) ?>"
                        placeholder="doctor@example.com"
                    >

                    <?php if (isset($errors['email'])): ?>
                        <span class="form-error">
                            <?= e($errors['email']) ?>
                        </span>
                    <?php endif; ?>
                </div>

            </div>

            <div class="form-row">

                <div class="form-group">
                    <label class="form-label" for="phone">
                        Phone Number
                    </label>

                    <input
                        class="form-control"
                        type="text"
                        id="phone"
                        name="phone"
                        value="<?= e(
                            $_POST['phone']
                            ?? $formDoctor['phone']
                            ?? ''
                        ) ?>"
                        placeholder="Enter phone number"
                    >

                    <?php if (isset($errors['phone'])): ?>
                        <span class="form-error">
                            <?= e($errors['phone']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label" for="department_id">
                        Department
                    </label>

                    <select
                        class="form-control"
                        id="department_id"
                        name="department_id"
                    >
                        <option value="">
                            Select department
                        </option>

                        <?php
                        $selectedDepartment = (int) (
                            $_POST['department_id']
                            ?? $formDoctor['department_id']
                            ?? 0
                        );
                        ?>

                        <?php foreach ($departments as $department): ?>
                            <option
                                value="<?= (int) $department['id'] ?>"
                                <?= $selectedDepartment ===
                                    (int) $department['id']
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= e($department['department_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <?php if (isset($errors['department_id'])): ?>
                        <span class="form-error">
                            <?= e($errors['department_id']) ?>
                        </span>
                    <?php endif; ?>
                </div>

            </div>

            <div class="form-row">

                <div class="form-group">
                    <label class="form-label" for="specialization">
                        Specialization
                    </label>

                    <input
                        class="form-control"
                        type="text"
                        id="specialization"
                        name="specialization"
                        value="<?= e(
                            $_POST['specialization']
                            ?? $formDoctor['specialization']
                            ?? ''
                        ) ?>"
                        placeholder="Example: Cardiologist"
                    >

                    <?php if (isset($errors['specialization'])): ?>
                        <span class="form-error">
                            <?= e($errors['specialization']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label" for="license_number">
                        License Number
                    </label>

                    <input
                        class="form-control"
                        type="text"
                        id="license_number"
                        name="license_number"
                        value="<?= e(
                            $_POST['license_number']
                            ?? $formDoctor['license_number']
                            ?? ''
                        ) ?>"
                        placeholder="Optional license number"
                    >
                </div>

            </div>

            <div class="form-group">
                <label class="form-label" for="password">
                    <?= $editDoctor
                        ? 'New Password'
                        : 'Account Password' ?>
                </label>

                <input
                    class="form-control"
                    type="password"
                    id="password"
                    name="password"
                    placeholder="<?= $editDoctor
                        ? 'Leave empty to keep current password'
                        : 'At least 6 characters' ?>"
                >

                <?php if (isset($errors['password'])): ?>
                    <span class="form-error">
                        <?= e($errors['password']) ?>
                    </span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="bio">
                    Doctor Biography
                </label>

                <textarea
                    class="form-control"
                    id="bio"
                    name="bio"
                    placeholder="Enter a short doctor biography"
                ><?= e(
                    $_POST['bio']
                    ?? $formDoctor['bio']
                    ?? ''
                ) ?></textarea>
            </div>

            <button
                class="btn btn-primary"
                type="submit"
            >
                <?= $editDoctor
                    ? 'Update Doctor'
                    : 'Add Doctor' ?>
            </button>

        </form>

    </section>

    <section class="card">

        <div class="card-header">
            <div>
                <h3>Registered Doctors</h3>

                <p>
                    View and manage all doctors in the system.
                </p>
            </div>
        </div>

        <?php if ($doctors): ?>

            <div class="table-wrapper">
                <table class="table">

                    <thead>
                        <tr>
                            <th>Doctor</th>
                            <th>Department</th>
                            <th>Phone</th>
                            <th>Schedules</th>
                            <th>Appointments</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($doctors as $doctor): ?>

                            <tr>
                                <td>
                                    <strong>
                                        Dr. <?= e($doctor['full_name']) ?>
                                    </strong>

                                    <br>

                                    <span class="text-muted">
                                        <?= e($doctor['email']) ?>
                                    </span>

                                    <br>

                                    <span class="text-muted">
                                        <?= e($doctor['specialization']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= e($doctor['department_name']) ?>
                                </td>

                                <td>
                                    <?= e($doctor['phone']) ?>
                                </td>

                                <td>
                                    <?= (int) $doctor['schedule_count'] ?>
                                </td>

                                <td>
                                    <?= (int) $doctor['appointment_count'] ?>
                                </td>

                                <td>
                                    <span
                                        class="badge badge-<?= e($doctor['status']) ?>"
                                    >
                                        <?= e(
                                            formatStatus(
                                                $doctor['status']
                                            )
                                        ) ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="table-actions">

                                        <a
                                            class="btn btn-light btn-sm"
                                            href="<?= BASE_URL ?>/admin/doctors.php?edit=<?= (int) $doctor['doctor_id'] ?>"
                                        >
                                            Edit
                                        </a>

                                        <form method="POST">
                                            <input
                                                type="hidden"
                                                name="action"
                                                value="toggle_status"
                                            >

                                            <input
                                                type="hidden"
                                                name="doctor_id"
                                                value="<?= (int) $doctor['doctor_id'] ?>"
                                            >

                                            <button
                                                class="btn btn-warning btn-sm"
                                                type="submit"
                                            >
                                                <?= $doctor['status'] === 'active'
                                                    ? 'Deactivate'
                                                    : 'Activate' ?>
                                            </button>
                                        </form>

                                        <form
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this doctor?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete"
                                            >

                                            <input
                                                type="hidden"
                                                name="doctor_id"
                                                value="<?= (int) $doctor['doctor_id'] ?>"
                                            >

                                            <button
                                                class="btn btn-danger btn-sm"
                                                type="submit"
                                            >
                                                Delete
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>
            </div>

        <?php else: ?>

            <div class="empty-state">
                <h3>No doctors added yet</h3>

                <p>
                    Use the form above to add the first clinic doctor.
                </p>
            </div>

        <?php endif; ?>

    </section>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>