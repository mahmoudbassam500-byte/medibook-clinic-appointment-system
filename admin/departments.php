<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

$pageTitle = 'Manage Departments';
$errors = [];
$editDepartment = null;

if (isset($_GET['edit'])) {
    $departmentId = (int) $_GET['edit'];

    $editStmt = $pdo->prepare(
        'SELECT
            id,
            department_name,
            description
         FROM departments
         WHERE id = :department_id
         LIMIT 1'
    );

    $editStmt->execute([
        'department_id' => $departmentId,
    ]);

    $editDepartment = $editStmt->fetch();

    if (!$editDepartment) {
        setFlash('error', 'Department record was not found.');
        redirect('admin/departments.php');
    }
}

if (isPostRequest()) {
    $action = $_POST['action'] ?? '';

    if (in_array($action, ['create', 'update'], true)) {
        $departmentId = (int) ($_POST['department_id'] ?? 0);
        $departmentName = trim($_POST['department_name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($departmentName === '') {
            $errors['department_name'] =
                'Department name is required.';
        } elseif (strlen($departmentName) < 3) {
            $errors['department_name'] =
                'Department name must contain at least 3 characters.';
        } elseif (strlen($departmentName) > 150) {
            $errors['department_name'] =
                'Department name cannot exceed 150 characters.';
        }

        if (strlen($description) > 1000) {
            $errors['description'] =
                'Description cannot exceed 1000 characters.';
        }

        if (!isset($errors['department_name'])) {
            if ($action === 'update') {
                $duplicateStmt = $pdo->prepare(
                    'SELECT id
                     FROM departments
                     WHERE department_name = :department_name
                       AND id != :department_id
                     LIMIT 1'
                );

                $duplicateStmt->execute([
                    'department_name' => $departmentName,
                    'department_id' => $departmentId,
                ]);
            } else {
                $duplicateStmt = $pdo->prepare(
                    'SELECT id
                     FROM departments
                     WHERE department_name = :department_name
                     LIMIT 1'
                );

                $duplicateStmt->execute([
                    'department_name' => $departmentName,
                ]);
            }

            if ($duplicateStmt->fetch()) {
                $errors['department_name'] =
                    'This department name already exists.';
            }
        }

        if (!$errors) {
            if ($action === 'create') {
                $insertStmt = $pdo->prepare(
                    'INSERT INTO departments
                        (
                            department_name,
                            description
                        )
                     VALUES
                        (
                            :department_name,
                            :description
                        )'
                );

                $insertStmt->execute([
                    'department_name' => $departmentName,
                    'description' =>
                        $description !== ''
                            ? $description
                            : null,
                ]);

                setFlash(
                    'success',
                    'Department was added successfully.'
                );
            } else {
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
                    setFlash(
                        'error',
                        'Department record was not found.'
                    );

                    redirect('admin/departments.php');
                }

                $updateStmt = $pdo->prepare(
                    'UPDATE departments
                     SET
                        department_name = :department_name,
                        description = :description
                     WHERE id = :department_id'
                );

                $updateStmt->execute([
                    'department_name' => $departmentName,
                    'description' =>
                        $description !== ''
                            ? $description
                            : null,
                    'department_id' => $departmentId,
                ]);

                setFlash(
                    'success',
                    'Department was updated successfully.'
                );
            }

            redirect('admin/departments.php');
        }
    }

    if ($action === 'delete') {
        $departmentId = (int) ($_POST['department_id'] ?? 0);

        $departmentStmt = $pdo->prepare(
            'SELECT
                dep.id,
                COUNT(d.id) AS doctor_count
             FROM departments dep
             LEFT JOIN doctors d
                ON d.department_id = dep.id
             WHERE dep.id = :department_id
             GROUP BY dep.id
             LIMIT 1'
        );

        $departmentStmt->execute([
            'department_id' => $departmentId,
        ]);

        $department = $departmentStmt->fetch();

        if (!$department) {
            setFlash(
                'error',
                'Department record was not found.'
            );
        } elseif ((int) $department['doctor_count'] > 0) {
            setFlash(
                'error',
                'This department cannot be deleted because doctors are assigned to it.'
            );
        } else {
            $deleteStmt = $pdo->prepare(
                'DELETE FROM departments
                 WHERE id = :department_id'
            );

            $deleteStmt->execute([
                'department_id' => $departmentId,
            ]);

            setFlash(
                'success',
                'Department was deleted successfully.'
            );
        }

        redirect('admin/departments.php');
    }
}

$totalDepartments = (int) $pdo
    ->query('SELECT COUNT(*) FROM departments')
    ->fetchColumn();

$totalDoctors = (int) $pdo
    ->query('SELECT COUNT(*) FROM doctors')
    ->fetchColumn();

$departmentsWithDoctors = (int) $pdo
    ->query(
        'SELECT COUNT(DISTINCT department_id)
         FROM doctors'
    )
    ->fetchColumn();

$emptyDepartments =
    $totalDepartments - $departmentsWithDoctors;

$departmentsStmt = $pdo->query(
    'SELECT
        dep.id,
        dep.department_name,
        dep.description,
        dep.created_at,
        COUNT(DISTINCT d.id) AS doctor_count,
        COUNT(DISTINCT a.id) AS appointment_count
     FROM departments dep
     LEFT JOIN doctors d
        ON d.department_id = dep.id
     LEFT JOIN appointments a
        ON a.doctor_id = d.id
     GROUP BY
        dep.id,
        dep.department_name,
        dep.description,
        dep.created_at
     ORDER BY dep.department_name ASC'
);

$departments = $departmentsStmt->fetchAll();

$formDepartment = $editDepartment ?? [];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">

    <div class="page-header">
        <div>
            <h1>Manage Departments</h1>

            <p>
                Add, edit, and organize the clinic medical departments.
            </p>
        </div>

        <a
            class="btn btn-light"
            href="<?= BASE_URL ?>/admin/dashboard.php"
        >
            Back to Dashboard
        </a>
    </div>

    <div class="grid grid-4 mb-3">

        <div class="card stat-card">
            <p class="stat-label">
                Total Departments
            </p>

            <div class="stat-number">
                <?= $totalDepartments ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">
                Registered Doctors
            </p>

            <div class="stat-number">
                <?= $totalDoctors ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">
                Departments with Doctors
            </p>

            <div class="stat-number">
                <?= $departmentsWithDoctors ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">
                Empty Departments
            </p>

            <div class="stat-number">
                <?= $emptyDepartments ?>
            </div>
        </div>

    </div>

    <section class="card mb-3">

        <div class="card-header">
            <div>
                <h3>
                    <?= $editDepartment
                        ? 'Edit Department'
                        : 'Add New Department' ?>
                </h3>

                <p>
                    Enter the department name and a short description.
                </p>
            </div>

            <?php if ($editDepartment): ?>
                <a
                    class="btn btn-light btn-sm"
                    href="<?= BASE_URL ?>/admin/departments.php"
                >
                    Cancel Edit
                </a>
            <?php endif; ?>
        </div>

        <form method="POST">

            <input
                type="hidden"
                name="action"
                value="<?= $editDepartment ? 'update' : 'create' ?>"
            >

            <input
                type="hidden"
                name="department_id"
                value="<?= (int) (
                    $formDepartment['id'] ?? 0
                ) ?>"
            >

            <div class="form-group">
                <label
                    class="form-label"
                    for="department_name"
                >
                    Department Name
                </label>

                <input
                    class="form-control"
                    type="text"
                    id="department_name"
                    name="department_name"
                    value="<?= e(
                        $_POST['department_name']
                        ?? $formDepartment['department_name']
                        ?? ''
                    ) ?>"
                    placeholder="Enter department name"
                >

                <?php if (isset($errors['department_name'])): ?>
                    <span class="form-error">
                        <?= e($errors['department_name']) ?>
                    </span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label
                    class="form-label"
                    for="description"
                >
                    Description
                </label>

                <textarea
                    class="form-control"
                    id="description"
                    name="description"
                    placeholder="Enter a short department description"
                ><?= e(
                    $_POST['description']
                    ?? $formDepartment['description']
                    ?? ''
                ) ?></textarea>

                <?php if (isset($errors['description'])): ?>
                    <span class="form-error">
                        <?= e($errors['description']) ?>
                    </span>
                <?php endif; ?>
            </div>

            <button
                class="btn btn-primary"
                type="submit"
            >
                <?= $editDepartment
                    ? 'Update Department'
                    : 'Add Department' ?>
            </button>

        </form>

    </section>

    <section class="card">

        <div class="card-header">
            <div>
                <h3>Medical Departments</h3>

                <p>
                    View department information and connected records.
                </p>
            </div>
        </div>

        <?php if ($departments): ?>

            <div class="table-wrapper">
                <table class="table">

                    <thead>
                        <tr>
                            <th>Department</th>
                            <th>Description</th>
                            <th>Doctors</th>
                            <th>Appointments</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($departments as $department): ?>

                            <tr>
                                <td>
                                    <strong>
                                        <?= e(
                                            $department['department_name']
                                        ) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= $department['description']
                                        ? e($department['description'])
                                        : 'No description provided' ?>
                                </td>

                                <td>
                                    <?= (int) $department['doctor_count'] ?>
                                </td>

                                <td>
                                    <?= (int) $department['appointment_count'] ?>
                                </td>

                                <td>
                                    <?= e(
                                        date(
                                            'Y-m-d',
                                            strtotime(
                                                $department['created_at']
                                            )
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <div class="table-actions">

                                        <a
                                            class="btn btn-light btn-sm"
                                            href="<?= BASE_URL ?>/admin/departments.php?edit=<?= (int) $department['id'] ?>"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this department?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete"
                                            >

                                            <input
                                                type="hidden"
                                                name="department_id"
                                                value="<?= (int) $department['id'] ?>"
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
                <h3>No departments found</h3>

                <p>
                    Use the form above to add the first medical department.
                </p>
            </div>

        <?php endif; ?>

    </section>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>