<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('doctor');

$pageTitle = 'Doctor Appointments';
$userId = (int) $_SESSION['user_id'];

$doctorStmt = $pdo->prepare(
    'SELECT id
     FROM doctors
     WHERE user_id = :user_id
     LIMIT 1'
);

$doctorStmt->execute([
    'user_id' => $userId,
]);

$doctor = $doctorStmt->fetch();

if (!$doctor) {
    logoutUser();
    redirect('login.php');
}

$doctorId = (int) $doctor['id'];

$allowedFilters = [
    'all',
    'pending',
    'approved',
    'rejected',
    'cancelled',
    'completed',
];

$statusFilter = $_GET['status'] ?? 'all';

if (!in_array($statusFilter, $allowedFilters, true)) {
    $statusFilter = 'all';
}

if (isPostRequest()) {
    $action = $_POST['action'] ?? '';
    $appointmentId = (int) ($_POST['appointment_id'] ?? 0);

    if ($action === 'complete' && $appointmentId > 0) {
        try {
            $pdo->beginTransaction();

            $appointmentStmt = $pdo->prepare(
                'SELECT
                    a.id,
                    a.status,
                    patient_user.id AS patient_user_id
                 FROM appointments a
                 INNER JOIN patients p
                    ON p.id = a.patient_id
                 INNER JOIN users patient_user
                    ON patient_user.id = p.user_id
                 WHERE a.id = :appointment_id
                   AND a.doctor_id = :doctor_id
                 LIMIT 1
                 FOR UPDATE'
            );

            $appointmentStmt->execute([
                'appointment_id' => $appointmentId,
                'doctor_id' => $doctorId,
            ]);

            $appointment = $appointmentStmt->fetch();

            if (!$appointment) {
                throw new RuntimeException(
                    'Appointment record was not found.'
                );
            }

            if ($appointment['status'] !== 'approved') {
                throw new RuntimeException(
                    'Only an approved appointment can be completed.'
                );
            }

            $updateStmt = $pdo->prepare(
                "UPDATE appointments
                 SET status = 'completed'
                 WHERE id = :appointment_id"
            );

            $updateStmt->execute([
                'appointment_id' => $appointmentId,
            ]);

            $notificationStmt = $pdo->prepare(
                'INSERT INTO notifications
                    (user_id, title, message)
                 VALUES
                    (:user_id, :title, :message)'
            );

            $notificationStmt->execute([
                'user_id' => $appointment['patient_user_id'],
                'title' => 'Appointment Completed',
                'message' =>
                    'Your medical appointment was marked as completed.',
            ]);

            $pdo->commit();

            setFlash(
                'success',
                'Appointment was marked as completed successfully.'
            );
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            setFlash('error', $exception->getMessage());
        }

        redirect('doctor/appointments.php');
    }
}

$totalStmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM appointments
     WHERE doctor_id = :doctor_id'
);

$totalStmt->execute([
    'doctor_id' => $doctorId,
]);

$totalAppointments = (int) $totalStmt->fetchColumn();

$pendingStmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM appointments
     WHERE doctor_id = :doctor_id
       AND status = 'pending'"
);

$pendingStmt->execute([
    'doctor_id' => $doctorId,
]);

$pendingAppointments = (int) $pendingStmt->fetchColumn();

$approvedStmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM appointments
     WHERE doctor_id = :doctor_id
       AND status = 'approved'"
);

$approvedStmt->execute([
    'doctor_id' => $doctorId,
]);

$approvedAppointments = (int) $approvedStmt->fetchColumn();

$completedStmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM appointments
     WHERE doctor_id = :doctor_id
       AND status = 'completed'"
);

$completedStmt->execute([
    'doctor_id' => $doctorId,
]);

$completedAppointments = (int) $completedStmt->fetchColumn();

$sql = '
    SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.status,
        a.notes,
        a.admin_note,
        a.created_at,
        patient_user.full_name AS patient_name,
        patient_user.email AS patient_email,
        patient_user.phone AS patient_phone,
        p.date_of_birth,
        p.gender,
        p.address
    FROM appointments a
    INNER JOIN patients p
        ON p.id = a.patient_id
    INNER JOIN users patient_user
        ON patient_user.id = p.user_id
    WHERE a.doctor_id = :doctor_id
';

$params = [
    'doctor_id' => $doctorId,
];

if ($statusFilter !== 'all') {
    $sql .= ' AND a.status = :status';
    $params['status'] = $statusFilter;
}

$sql .= '
    ORDER BY
        a.appointment_date DESC,
        a.appointment_time DESC
';

$appointmentsStmt = $pdo->prepare($sql);
$appointmentsStmt->execute($params);

$appointments = $appointmentsStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">

    <div class="page-header">
        <div>
            <h1>Patient Appointments</h1>

            <p>
                View your patient appointments and their current statuses.
            </p>
        </div>

        <a
            class="btn btn-light"
            href="<?= BASE_URL ?>/doctor/dashboard.php"
        >
            Back to Dashboard
        </a>
    </div>

    <div class="grid grid-4 mb-3">

        <div class="card stat-card">
            <p class="stat-label">Total Appointments</p>

            <div class="stat-number">
                <?= $totalAppointments ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">Pending</p>

            <div class="stat-number">
                <?= $pendingAppointments ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">Approved</p>

            <div class="stat-number">
                <?= $approvedAppointments ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">Completed</p>

            <div class="stat-number">
                <?= $completedAppointments ?>
            </div>
        </div>

    </div>

    <section class="card mb-3">

        <form
            method="GET"
            action="<?= BASE_URL ?>/doctor/appointments.php"
        >
            <div class="form-row">

                <div class="form-group">
                    <label class="form-label" for="status">
                        Filter by Status
                    </label>

                    <select
                        class="form-control"
                        id="status"
                        name="status"
                    >
                        <?php foreach ($allowedFilters as $filter): ?>
                            <option
                                value="<?= e($filter) ?>"
                                <?= $statusFilter === $filter
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= e(formatStatus($filter)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div
                    class="form-group flex items-center gap-1"
                    style="padding-top: 31px;"
                >
                    <button
                        class="btn btn-primary"
                        type="submit"
                    >
                        Apply Filter
                    </button>

                    <a
                        class="btn btn-light"
                        href="<?= BASE_URL ?>/doctor/appointments.php"
                    >
                        Clear
                    </a>
                </div>

            </div>
        </form>

    </section>

    <section class="card">

        <div class="card-header">
            <div>
                <h3>Appointment Records</h3>

                <p>
                    Patient information and appointment details.
                </p>
            </div>
        </div>

        <?php if ($appointments): ?>

            <div class="table-wrapper">
                <table class="table">

                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Patient Details</th>
                            <th>Date and Time</th>
                            <th>Notes</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($appointments as $appointment): ?>

                            <tr>
                                <td>
                                    <strong>
                                        <?= e($appointment['patient_name']) ?>
                                    </strong>

                                    <br>

                                    <span class="text-muted">
                                        <?= e($appointment['patient_email']) ?>
                                    </span>

                                    <br>

                                    <span class="text-muted">
                                        <?= e($appointment['patient_phone']) ?>
                                    </span>
                                </td>

                                <td>
                                    <strong>Date of Birth:</strong>

                                    <br>

                                    <?= e($appointment['date_of_birth']) ?>

                                    <br>

                                    <strong>Gender:</strong>

                                    <?= e(
                                        formatStatus(
                                            $appointment['gender']
                                        )
                                    ) ?>

                                    <br>

                                    <strong>Address:</strong>

                                    <?= e($appointment['address']) ?>
                                </td>

                                <td>
                                    <?= e($appointment['appointment_date']) ?>

                                    <br>

                                    <?= e(
                                        date(
                                            'h:i A',
                                            strtotime(
                                                $appointment['appointment_time']
                                            )
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <?= $appointment['notes']
                                        ? e($appointment['notes'])
                                        : 'No patient notes' ?>

                                    <?php if ($appointment['admin_note']): ?>
                                        <br><br>

                                        <strong>Admin Note:</strong>

                                        <br>

                                        <?= e($appointment['admin_note']) ?>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span
                                        class="badge badge-<?= e($appointment['status']) ?>"
                                    >
                                        <?= e(
                                            formatStatus(
                                                $appointment['status']
                                            )
                                        ) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($appointment['status'] === 'approved'): ?>

                                        <form
                                            method="POST"
                                            onsubmit="return confirm('Mark this appointment as completed?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="action"
                                                value="complete"
                                            >

                                            <input
                                                type="hidden"
                                                name="appointment_id"
                                                value="<?= (int) $appointment['id'] ?>"
                                            >

                                            <button
                                                class="btn btn-success btn-sm"
                                                type="submit"
                                            >
                                                Mark Completed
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
                <h3>No appointments found</h3>

                <p>
                    Patient appointments will appear here after booking.
                </p>
            </div>

        <?php endif; ?>

    </section>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>