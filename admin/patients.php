<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

$pageTitle = 'Manage Patients';

$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? 'all';

$allowedStatuses = [
    'all',
    'active',
    'inactive',
];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'all';
}

if (isPostRequest()) {
    $action = $_POST['action'] ?? '';
    $patientId = (int) ($_POST['patient_id'] ?? 0);

    if ($action === 'toggle_status' && $patientId > 0) {
        $patientStmt = $pdo->prepare(
            'SELECT
                p.id,
                u.id AS user_id,
                u.status
             FROM patients p
             INNER JOIN users u
                ON u.id = p.user_id
             WHERE p.id = :patient_id
             LIMIT 1'
        );

        $patientStmt->execute([
            'patient_id' => $patientId,
        ]);

        $patient = $patientStmt->fetch();

        if (!$patient) {
            setFlash('error', 'Patient record was not found.');
        } else {
            $newStatus = $patient['status'] === 'active'
                ? 'inactive'
                : 'active';

            $updateStmt = $pdo->prepare(
                'UPDATE users
                 SET status = :status
                 WHERE id = :user_id'
            );

            $updateStmt->execute([
                'status' => $newStatus,
                'user_id' => $patient['user_id'],
            ]);

            setFlash(
                'success',
                'Patient account status was updated successfully.'
            );
        }

        redirect('admin/patients.php');
    }
}

$totalPatients = (int) $pdo
    ->query('SELECT COUNT(*) FROM patients')
    ->fetchColumn();

$activePatients = (int) $pdo
    ->query(
        "SELECT COUNT(*)
         FROM patients p
         INNER JOIN users u
            ON u.id = p.user_id
         WHERE u.status = 'active'"
    )
    ->fetchColumn();

$inactivePatients = (int) $pdo
    ->query(
        "SELECT COUNT(*)
         FROM patients p
         INNER JOIN users u
            ON u.id = p.user_id
         WHERE u.status = 'inactive'"
    )
    ->fetchColumn();

$totalPatientAppointments = (int) $pdo
    ->query('SELECT COUNT(*) FROM appointments')
    ->fetchColumn();

$sql = '
    SELECT
        p.id AS patient_id,
        p.date_of_birth,
        p.gender,
        p.address,
        u.full_name,
        u.email,
        u.phone,
        u.status,
        u.created_at,
        COUNT(a.id) AS appointment_count,
        SUM(
            CASE
                WHEN a.status = "pending"
                THEN 1
                ELSE 0
            END
        ) AS pending_count,
        SUM(
            CASE
                WHEN a.status = "completed"
                THEN 1
                ELSE 0
            END
        ) AS completed_count
    FROM patients p
    INNER JOIN users u
        ON u.id = p.user_id
    LEFT JOIN appointments a
        ON a.patient_id = p.id
    WHERE 1 = 1
';

$params = [];

if ($search !== '') {
    $sql .= '
        AND (
            u.full_name LIKE :search
            OR u.email LIKE :search
            OR u.phone LIKE :search
            OR p.address LIKE :search
        )
    ';

    $params['search'] = '%' . $search . '%';
}

if ($statusFilter !== 'all') {
    $sql .= ' AND u.status = :status';

    $params['status'] = $statusFilter;
}

$sql .= '
    GROUP BY
        p.id,
        p.date_of_birth,
        p.gender,
        p.address,
        u.full_name,
        u.email,
        u.phone,
        u.status,
        u.created_at
    ORDER BY p.id DESC
';

$patientsStmt = $pdo->prepare($sql);
$patientsStmt->execute($params);

$patients = $patientsStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">

    <div class="page-header">
        <div>
            <h1>Manage Patients</h1>

            <p>
                View registered patients and manage their account status.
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
                Registered Patients
            </p>

            <div class="stat-number">
                <?= $totalPatients ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">
                Active Patients
            </p>

            <div class="stat-number">
                <?= $activePatients ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">
                Inactive Patients
            </p>

            <div class="stat-number">
                <?= $inactivePatients ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">
                Patient Appointments
            </p>

            <div class="stat-number">
                <?= $totalPatientAppointments ?>
            </div>
        </div>

    </div>

    <section class="card mb-3">

        <form
            method="GET"
            action="<?= BASE_URL ?>/admin/patients.php"
        >
            <div class="form-row">

                <div class="form-group">
                    <label
                        class="form-label"
                        for="search"
                    >
                        Search Patients
                    </label>

                    <input
                        class="form-control"
                        type="text"
                        id="search"
                        name="search"
                        value="<?= e($search) ?>"
                        placeholder="Name, email, phone, or address"
                    >
                </div>

                <div class="form-group">
                    <label
                        class="form-label"
                        for="status"
                    >
                        Account Status
                    </label>

                    <select
                        class="form-control"
                        id="status"
                        name="status"
                    >
                        <option
                            value="all"
                            <?= $statusFilter === 'all'
                                ? 'selected'
                                : '' ?>
                        >
                            All Statuses
                        </option>

                        <option
                            value="active"
                            <?= $statusFilter === 'active'
                                ? 'selected'
                                : '' ?>
                        >
                            Active
                        </option>

                        <option
                            value="inactive"
                            <?= $statusFilter === 'inactive'
                                ? 'selected'
                                : '' ?>
                        >
                            Inactive
                        </option>
                    </select>
                </div>

            </div>

            <div class="table-actions">

                <button
                    class="btn btn-primary"
                    type="submit"
                >
                    Search
                </button>

                <a
                    class="btn btn-light"
                    href="<?= BASE_URL ?>/admin/patients.php"
                >
                    Clear
                </a>

            </div>
        </form>

    </section>

    <section class="card">

        <div class="card-header">
            <div>
                <h3>Registered Patients</h3>

                <p>
                    Patient account information and appointment statistics.
                </p>
            </div>
        </div>

        <?php if ($patients): ?>

            <div class="table-wrapper">
                <table class="table">

                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Personal Information</th>
                            <th>Address</th>
                            <th>Appointments</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($patients as $patient): ?>

                            <tr>
                                <td>
                                    <strong>
                                        <?= e($patient['full_name']) ?>
                                    </strong>

                                    <br>

                                    <span class="text-muted">
                                        <?= e($patient['email']) ?>
                                    </span>

                                    <br>

                                    <span class="text-muted">
                                        <?= e($patient['phone']) ?>
                                    </span>
                                </td>

                                <td>
                                    <strong>Date of Birth:</strong>

                                    <br>

                                    <?= e($patient['date_of_birth']) ?>

                                    <br>

                                    <strong>Gender:</strong>

                                    <?= e(
                                        formatStatus(
                                            $patient['gender']
                                        )
                                    ) ?>

                                    <br>

                                    <strong>Registered:</strong>

                                    <?= e(
                                        date(
                                            'Y-m-d',
                                            strtotime(
                                                $patient['created_at']
                                            )
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <?= $patient['address']
                                        ? e($patient['address'])
                                        : 'Not provided' ?>
                                </td>

                                <td>
                                    <strong>Total:</strong>
                                    <?= (int) $patient['appointment_count'] ?>

                                    <br>

                                    <strong>Pending:</strong>
                                    <?= (int) $patient['pending_count'] ?>

                                    <br>

                                    <strong>Completed:</strong>
                                    <?= (int) $patient['completed_count'] ?>
                                </td>

                                <td>
                                    <span
                                        class="badge badge-<?= e($patient['status']) ?>"
                                    >
                                        <?= e(
                                            formatStatus(
                                                $patient['status']
                                            )
                                        ) ?>
                                    </span>
                                </td>

                                <td>
                                    <form
                                        method="POST"
                                        onsubmit="return confirm('Are you sure you want to change this patient account status?');"
                                    >
                                        <input
                                            type="hidden"
                                            name="action"
                                            value="toggle_status"
                                        >

                                        <input
                                            type="hidden"
                                            name="patient_id"
                                            value="<?= (int) $patient['patient_id'] ?>"
                                        >

                                        <button
                                            class="btn btn-warning btn-sm"
                                            type="submit"
                                        >
                                            <?= $patient['status'] === 'active'
                                                ? 'Deactivate'
                                                : 'Activate' ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>
            </div>

        <?php else: ?>

            <div class="empty-state">
                <h3>No patients found</h3>

                <p>
                    No patient accounts match the selected search options.
                </p>
            </div>

        <?php endif; ?>

    </section>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>