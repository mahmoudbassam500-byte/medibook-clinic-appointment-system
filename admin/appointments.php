<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

$pageTitle = 'Manage Appointments';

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
    $appointmentId = (int) ($_POST['appointment_id'] ?? 0);
    $newStatus = $_POST['new_status'] ?? '';
    $adminNote = trim($_POST['admin_note'] ?? '');

    $allowedStatuses = [
        'approved',
        'rejected',
        'completed',
    ];

    if (
        $appointmentId <= 0 ||
        !in_array($newStatus, $allowedStatuses, true)
    ) {
        setFlash('error', 'Invalid appointment action.');
        redirect('admin/appointments.php');
    }

    try {
        $pdo->beginTransaction();

        $appointmentStmt = $pdo->prepare(
            'SELECT
                a.id,
                a.schedule_id,
                a.status,
                a.appointment_date,
                a.appointment_time,
                patient_user.id AS patient_user_id,
                patient_user.full_name AS patient_name,
                doctor_user.id AS doctor_user_id,
                doctor_user.full_name AS doctor_name
             FROM appointments a
             INNER JOIN patients p
                ON p.id = a.patient_id
             INNER JOIN users patient_user
                ON patient_user.id = p.user_id
             INNER JOIN doctors d
                ON d.id = a.doctor_id
             INNER JOIN users doctor_user
                ON doctor_user.id = d.user_id
             WHERE a.id = :appointment_id
             LIMIT 1
             FOR UPDATE'
        );

        $appointmentStmt->execute([
            'appointment_id' => $appointmentId,
        ]);

        $appointment = $appointmentStmt->fetch();

        if (!$appointment) {
            throw new RuntimeException(
                'Appointment record was not found.'
            );
        }

        $currentStatus = $appointment['status'];

        if (
            in_array(
                $currentStatus,
                ['rejected', 'cancelled', 'completed'],
                true
            )
        ) {
            throw new RuntimeException(
                'This appointment can no longer be changed.'
            );
        }

        if (
            $newStatus === 'completed' &&
            $currentStatus !== 'approved'
        ) {
            throw new RuntimeException(
                'Only an approved appointment can be completed.'
            );
        }

        $updateAppointment = $pdo->prepare(
            'UPDATE appointments
             SET
                status = :status,
                admin_note = :admin_note
             WHERE id = :appointment_id'
        );

        $updateAppointment->execute([
            'status' => $newStatus,
            'admin_note' => $adminNote !== ''
                ? $adminNote
                : null,
            'appointment_id' => $appointmentId,
        ]);

        if ($newStatus === 'rejected') {
            $updateSchedule = $pdo->prepare(
                "UPDATE schedules
                 SET status = 'available'
                 WHERE id = :schedule_id"
            );

            $updateSchedule->execute([
                'schedule_id' => $appointment['schedule_id'],
            ]);
        }

        if ($newStatus === 'approved') {
            $patientMessage =
                'Your appointment with Dr. ' .
                $appointment['doctor_name'] .
                ' on ' .
                $appointment['appointment_date'] .
                ' at ' .
                date(
                    'h:i A',
                    strtotime($appointment['appointment_time'])
                ) .
                ' was approved.';

            $doctorMessage =
                'The appointment with ' .
                $appointment['patient_name'] .
                ' was approved.';
        } elseif ($newStatus === 'rejected') {
            $patientMessage =
                'Your appointment request with Dr. ' .
                $appointment['doctor_name'] .
                ' was rejected.';

            $doctorMessage =
                'The appointment request with ' .
                $appointment['patient_name'] .
                ' was rejected.';
        } else {
            $patientMessage =
                'Your appointment with Dr. ' .
                $appointment['doctor_name'] .
                ' was marked as completed.';

            $doctorMessage =
                'The appointment with ' .
                $appointment['patient_name'] .
                ' was marked as completed.';
        }

        if ($adminNote !== '') {
            $patientMessage .= ' Admin note: ' . $adminNote;
        }

        $notificationStmt = $pdo->prepare(
            'INSERT INTO notifications
                (user_id, title, message)
             VALUES
                (:user_id, :title, :message)'
        );

        $notificationStmt->execute([
            'user_id' => $appointment['patient_user_id'],
            'title' => 'Appointment ' . ucfirst($newStatus),
            'message' => $patientMessage,
        ]);

        $notificationStmt->execute([
            'user_id' => $appointment['doctor_user_id'],
            'title' => 'Appointment ' . ucfirst($newStatus),
            'message' => $doctorMessage,
        ]);

        $pdo->commit();

        setFlash(
            'success',
            'Appointment status was updated successfully.'
        );
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        setFlash('error', $exception->getMessage());
    }

    redirect('admin/appointments.php');
}

$totalAppointments = (int) $pdo
    ->query('SELECT COUNT(*) FROM appointments')
    ->fetchColumn();

$pendingAppointments = (int) $pdo
    ->query(
        "SELECT COUNT(*)
         FROM appointments
         WHERE status = 'pending'"
    )
    ->fetchColumn();

$approvedAppointments = (int) $pdo
    ->query(
        "SELECT COUNT(*)
         FROM appointments
         WHERE status = 'approved'"
    )
    ->fetchColumn();

$completedAppointments = (int) $pdo
    ->query(
        "SELECT COUNT(*)
         FROM appointments
         WHERE status = 'completed'"
    )
    ->fetchColumn();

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
        doctor_user.full_name AS doctor_name,
        d.specialization,
        dep.department_name
    FROM appointments a
    INNER JOIN patients p
        ON p.id = a.patient_id
    INNER JOIN users patient_user
        ON patient_user.id = p.user_id
    INNER JOIN doctors d
        ON d.id = a.doctor_id
    INNER JOIN users doctor_user
        ON doctor_user.id = d.user_id
    INNER JOIN departments dep
        ON dep.id = d.department_id
';

$params = [];

if ($statusFilter !== 'all') {
    $sql .= ' WHERE a.status = :status';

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
            <h1>Manage Appointments</h1>

            <p>
                Review patient requests and update appointment statuses.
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
            action="<?= BASE_URL ?>/admin/appointments.php"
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
                        href="<?= BASE_URL ?>/admin/appointments.php"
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
                    All patient appointment requests and their details.
                </p>
            </div>
        </div>

        <?php if ($appointments): ?>

            <div class="table-wrapper">
                <table class="table">

                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Doctor</th>
                            <th>Date and Time</th>
                            <th>Notes</th>
                            <th>Status</th>
                            <th>Management</th>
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
                                    <strong>
                                        Dr. <?= e($appointment['doctor_name']) ?>
                                    </strong>

                                    <br>

                                    <span class="text-muted">
                                        <?= e($appointment['specialization']) ?>
                                    </span>

                                    <br>

                                    <span class="text-muted">
                                        <?= e($appointment['department_name']) ?>
                                    </span>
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
                                    <?php if ($appointment['status'] === 'pending'): ?>

                                        <form method="POST">

                                            <input
                                                type="hidden"
                                                name="appointment_id"
                                                value="<?= (int) $appointment['id'] ?>"
                                            >

                                            <div class="form-group">
                                                <input
                                                    class="form-control"
                                                    type="text"
                                                    name="admin_note"
                                                    placeholder="Optional admin note"
                                                >
                                            </div>

                                            <div class="table-actions">

                                                <button
                                                    class="btn btn-success btn-sm"
                                                    type="submit"
                                                    name="new_status"
                                                    value="approved"
                                                >
                                                    Approve
                                                </button>

                                                <button
                                                    class="btn btn-danger btn-sm"
                                                    type="submit"
                                                    name="new_status"
                                                    value="rejected"
                                                >
                                                    Reject
                                                </button>

                                            </div>

                                        </form>

                                    <?php elseif ($appointment['status'] === 'approved'): ?>

                                        <form method="POST">

                                            <input
                                                type="hidden"
                                                name="appointment_id"
                                                value="<?= (int) $appointment['id'] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="new_status"
                                                value="completed"
                                            >

                                            <input
                                                type="hidden"
                                                name="admin_note"
                                                value="<?= e(
                                                    $appointment['admin_note']
                                                    ?? ''
                                                ) ?>"
                                            >

                                            <button
                                                class="btn btn-primary btn-sm"
                                                type="submit"
                                            >
                                                Mark Completed
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span class="text-muted">
                                            No further action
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
                <h3>No appointment records found</h3>

                <p>
                    Appointment requests will appear here after patients book.
                </p>
            </div>

        <?php endif; ?>

    </section>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>