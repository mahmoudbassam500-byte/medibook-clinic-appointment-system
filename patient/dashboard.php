<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('patient');

$pageTitle = 'Patient Dashboard';

$userId = (int) $_SESSION['user_id'];

$patientStmt = $pdo->prepare(
    'SELECT
        p.id AS patient_id,
        p.date_of_birth,
        p.gender,
        p.address,
        u.full_name,
        u.email,
        u.phone
     FROM patients p
     INNER JOIN users u ON u.id = p.user_id
     WHERE p.user_id = :user_id
     LIMIT 1'
);

$patientStmt->execute([
    'user_id' => $userId,
]);

$patient = $patientStmt->fetch();

if (!$patient) {
    logoutUser();
    redirect('login.php');
}

$patientId = (int) $patient['patient_id'];

$totalAppointmentsStmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM appointments
     WHERE patient_id = :patient_id'
);

$totalAppointmentsStmt->execute([
    'patient_id' => $patientId,
]);

$totalAppointments = (int) $totalAppointmentsStmt->fetchColumn();

$pendingAppointmentsStmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM appointments
     WHERE patient_id = :patient_id
       AND status = 'pending'"
);

$pendingAppointmentsStmt->execute([
    'patient_id' => $patientId,
]);

$pendingAppointments = (int) $pendingAppointmentsStmt->fetchColumn();

$approvedAppointmentsStmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM appointments
     WHERE patient_id = :patient_id
       AND status = 'approved'"
);

$approvedAppointmentsStmt->execute([
    'patient_id' => $patientId,
]);

$approvedAppointments = (int) $approvedAppointmentsStmt->fetchColumn();

$notificationsStmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM notifications
     WHERE user_id = :user_id
       AND is_read = 0'
);

$notificationsStmt->execute([
    'user_id' => $userId,
]);

$unreadNotifications = (int) $notificationsStmt->fetchColumn();

$latestAppointmentsStmt = $pdo->prepare(
    'SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.status,
        a.notes,
        u.full_name AS doctor_name,
        d.specialization,
        dep.department_name
     FROM appointments a
     INNER JOIN doctors d ON d.id = a.doctor_id
     INNER JOIN users u ON u.id = d.user_id
     INNER JOIN departments dep ON dep.id = d.department_id
     WHERE a.patient_id = :patient_id
     ORDER BY a.created_at DESC
     LIMIT 5'
);

$latestAppointmentsStmt->execute([
    'patient_id' => $patientId,
]);

$latestAppointments = $latestAppointmentsStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">

    <div class="page-header">
        <div>
            <h1>Patient Dashboard</h1>

            <p>
                Welcome, <?= e($patient['full_name']) ?>.
                Manage your clinic appointments from here.
            </p>
        </div>

        <a
            class="btn btn-primary"
            href="<?= BASE_URL ?>/patient/doctors.php"
        >
            Browse Doctors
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
            <p class="stat-label">Unread Notifications</p>

            <div class="stat-number">
                <?= $unreadNotifications ?>
            </div>
        </div>

    </div>

    <div class="grid grid-2">

        <section class="card">
            <div class="card-header">
                <div>
                    <h3>Patient Information</h3>

                    <p>Your registered account details.</p>
                </div>
            </div>

            <p>
                <strong>Full Name:</strong>
                <?= e($patient['full_name']) ?>
            </p>

            <p class="mt-1">
                <strong>Email:</strong>
                <?= e($patient['email']) ?>
            </p>

            <p class="mt-1">
                <strong>Phone:</strong>
                <?= e($patient['phone']) ?>
            </p>

            <p class="mt-1">
                <strong>Date of Birth:</strong>
                <?= e($patient['date_of_birth']) ?>
            </p>

            <p class="mt-1">
                <strong>Gender:</strong>
                <?= e(formatStatus($patient['gender'])) ?>
            </p>

            <p class="mt-1">
                <strong>Address:</strong>
                <?= e($patient['address']) ?>
            </p>
        </section>

        <section class="card">
            <div class="card-header">
                <div>
                    <h3>Quick Actions</h3>

                    <p>Access the main patient services.</p>
                </div>
            </div>

            <div class="grid">

                <a
                    class="btn btn-primary btn-block"
                    href="<?= BASE_URL ?>/patient/doctors.php"
                >
                    View Doctors and Schedules
                </a>

                <a
                    class="btn btn-secondary btn-block"
                    href="<?= BASE_URL ?>/patient/appointments.php"
                >
                    View My Appointments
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

    <section class="card mt-3">

        <div class="card-header">
            <div>
                <h3>Recent Appointments</h3>

                <p>Your five most recently created appointments.</p>
            </div>

            <a
                class="btn btn-light btn-sm"
                href="<?= BASE_URL ?>/patient/appointments.php"
            >
                View All
            </a>
        </div>

        <?php if ($latestAppointments): ?>

            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Doctor</th>
                            <th>Department</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($latestAppointments as $appointment): ?>
                            <tr>
                                <td>
                                    <strong>
                                        <?= e($appointment['doctor_name']) ?>
                                    </strong>

                                    <br>

                                    <span class="text-muted">
                                        <?= e($appointment['specialization']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= e($appointment['department_name']) ?>
                                </td>

                                <td>
                                    <?= e($appointment['appointment_date']) ?>
                                </td>

                                <td>
                                    <?= e(
                                        date(
                                            'h:i A',
                                            strtotime($appointment['appointment_time'])
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <span
                                        class="badge badge-<?= e($appointment['status']) ?>"
                                    >
                                        <?= e(formatStatus($appointment['status'])) ?>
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
                    Browse available doctors and book your first appointment.
                </p>

                <a
                    class="btn btn-primary"
                    href="<?= BASE_URL ?>/patient/doctors.php"
                >
                    Browse Doctors
                </a>
            </div>

        <?php endif; ?>

    </section>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>