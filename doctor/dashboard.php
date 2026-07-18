<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('doctor');

$pageTitle = 'Doctor Dashboard';
$userId = (int) $_SESSION['user_id'];

$doctorStmt = $pdo->prepare(
    'SELECT
        d.id AS doctor_id,
        d.specialization,
        d.license_number,
        d.bio,
        u.full_name,
        u.email,
        u.phone,
        u.status,
        dep.department_name
     FROM doctors d
     INNER JOIN users u
        ON u.id = d.user_id
     INNER JOIN departments dep
        ON dep.id = d.department_id
     WHERE d.user_id = :user_id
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

$doctorId = (int) $doctor['doctor_id'];

$totalAppointmentsStmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM appointments
     WHERE doctor_id = :doctor_id'
);

$totalAppointmentsStmt->execute([
    'doctor_id' => $doctorId,
]);

$totalAppointments = (int) $totalAppointmentsStmt->fetchColumn();

$pendingAppointmentsStmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM appointments
     WHERE doctor_id = :doctor_id
       AND status = 'pending'"
);

$pendingAppointmentsStmt->execute([
    'doctor_id' => $doctorId,
]);

$pendingAppointments = (int) $pendingAppointmentsStmt->fetchColumn();

$approvedAppointmentsStmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM appointments
     WHERE doctor_id = :doctor_id
       AND status = 'approved'"
);

$approvedAppointmentsStmt->execute([
    'doctor_id' => $doctorId,
]);

$approvedAppointments = (int) $approvedAppointmentsStmt->fetchColumn();

$completedAppointmentsStmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM appointments
     WHERE doctor_id = :doctor_id
       AND status = 'completed'"
);

$completedAppointmentsStmt->execute([
    'doctor_id' => $doctorId,
]);

$completedAppointments = (int) $completedAppointmentsStmt->fetchColumn();

$totalSchedulesStmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM schedules
     WHERE doctor_id = :doctor_id'
);

$totalSchedulesStmt->execute([
    'doctor_id' => $doctorId,
]);

$totalSchedules = (int) $totalSchedulesStmt->fetchColumn();

$availableSchedulesStmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM schedules
     WHERE doctor_id = :doctor_id
       AND status = 'available'
       AND available_date >= CURDATE()"
);

$availableSchedulesStmt->execute([
    'doctor_id' => $doctorId,
]);

$availableSchedules = (int) $availableSchedulesStmt->fetchColumn();

$latestAppointmentsStmt = $pdo->prepare(
    'SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.status,
        a.notes,
        a.admin_note,
        patient_user.full_name AS patient_name,
        patient_user.email AS patient_email,
        patient_user.phone AS patient_phone
     FROM appointments a
     INNER JOIN patients p
        ON p.id = a.patient_id
     INNER JOIN users patient_user
        ON patient_user.id = p.user_id
     WHERE a.doctor_id = :doctor_id
     ORDER BY
        a.appointment_date DESC,
        a.appointment_time DESC
     LIMIT 5'
);

$latestAppointmentsStmt->execute([
    'doctor_id' => $doctorId,
]);

$latestAppointments = $latestAppointmentsStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">

    <div class="page-header">
        <div>
            <h1>Doctor Dashboard</h1>

            <p>
                Welcome, Dr. <?= e($doctor['full_name']) ?>.
                View your schedules and patient appointments.
            </p>
        </div>

        <a
            class="btn btn-primary"
            href="<?= BASE_URL ?>/doctor/appointments.php"
        >
            View Appointments
        </a>
    </div>

    <div class="grid grid-3 mb-3">

        <div class="card stat-card">
            <p class="stat-label">Total Appointments</p>

            <div class="stat-number">
                <?= $totalAppointments ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">Pending Appointments</p>

            <div class="stat-number">
                <?= $pendingAppointments ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">Approved Appointments</p>

            <div class="stat-number">
                <?= $approvedAppointments ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">Completed Appointments</p>

            <div class="stat-number">
                <?= $completedAppointments ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">Total Schedules</p>

            <div class="stat-number">
                <?= $totalSchedules ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">Available Schedules</p>

            <div class="stat-number">
                <?= $availableSchedules ?>
            </div>
        </div>

    </div>

    <div class="grid grid-2 mb-3">

        <section class="card">

            <div class="card-header">
                <div>
                    <h3>Doctor Information</h3>

                    <p>Your registered professional information.</p>
                </div>
            </div>

            <p>
                <strong>Full Name:</strong>
                Dr. <?= e($doctor['full_name']) ?>
            </p>

            <p class="mt-1">
                <strong>Email:</strong>
                <?= e($doctor['email']) ?>
            </p>

            <p class="mt-1">
                <strong>Phone:</strong>
                <?= e($doctor['phone']) ?>
            </p>

            <p class="mt-1">
                <strong>Department:</strong>
                <?= e($doctor['department_name']) ?>
            </p>

            <p class="mt-1">
                <strong>Specialization:</strong>
                <?= e($doctor['specialization']) ?>
            </p>

            <p class="mt-1">
                <strong>License Number:</strong>
                <?= $doctor['license_number']
                    ? e($doctor['license_number'])
                    : 'Not provided' ?>
            </p>

            <p class="mt-1">
                <strong>Biography:</strong>
                <?= $doctor['bio']
                    ? e($doctor['bio'])
                    : 'No biography provided.' ?>
            </p>

        </section>

        <section class="card">

            <div class="card-header">
                <div>
                    <h3>Quick Actions</h3>

                    <p>Access the main doctor services.</p>
                </div>
            </div>

            <div class="grid">

                <a
                    class="btn btn-primary btn-block"
                    href="<?= BASE_URL ?>/doctor/appointments.php"
                >
                    View Patient Appointments
                </a>

                <a
                    class="btn btn-success btn-block"
                    href="<?= BASE_URL ?>/doctor/schedules.php"
                >
                    View My Schedules
                </a>

                <a
                    class="btn btn-light btn-block"
                    href="<?= BASE_URL ?>/notifications.php"
                >
                    View Notifications
                </a>

            </div>

        </section>

    </div>

    <section class="card">

        <div class="card-header">
            <div>
                <h3>Recent Appointments</h3>

                <p>
                    Your five most recent patient appointments.
                </p>
            </div>

            <a
                class="btn btn-light btn-sm"
                href="<?= BASE_URL ?>/doctor/appointments.php"
            >
                View All
            </a>
        </div>

        <?php if ($latestAppointments): ?>

            <div class="table-wrapper">
                <table class="table">

                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Notes</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($latestAppointments as $appointment): ?>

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
                                    <?= e($appointment['appointment_date']) ?>
                                </td>

                                <td>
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
                                        : 'No notes' ?>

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
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>
            </div>

        <?php else: ?>

            <div class="empty-state">
                <h3>No appointments yet</h3>

                <p>
                    Patient appointments will appear here after booking.
                </p>
            </div>

        <?php endif; ?>

    </section>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>