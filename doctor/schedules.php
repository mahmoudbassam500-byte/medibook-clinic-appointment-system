<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('doctor');

$pageTitle = 'My Schedules';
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

$totalStmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM schedules
     WHERE doctor_id = :doctor_id'
);

$totalStmt->execute([
    'doctor_id' => $doctorId,
]);

$totalSchedules = (int) $totalStmt->fetchColumn();

$availableStmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM schedules
     WHERE doctor_id = :doctor_id
       AND status = 'available'
       AND available_date >= CURDATE()"
);

$availableStmt->execute([
    'doctor_id' => $doctorId,
]);

$availableSchedules = (int) $availableStmt->fetchColumn();

$bookedStmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM schedules
     WHERE doctor_id = :doctor_id
       AND status = 'booked'"
);

$bookedStmt->execute([
    'doctor_id' => $doctorId,
]);

$bookedSchedules = (int) $bookedStmt->fetchColumn();

$unavailableStmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM schedules
     WHERE doctor_id = :doctor_id
       AND status = 'unavailable'"
);

$unavailableStmt->execute([
    'doctor_id' => $doctorId,
]);

$unavailableSchedules = (int) $unavailableStmt->fetchColumn();

$schedulesStmt = $pdo->prepare(
    'SELECT
        s.id,
        s.available_date,
        s.start_time,
        s.end_time,
        s.status,
        a.status AS appointment_status,
        patient_user.full_name AS patient_name,
        patient_user.phone AS patient_phone
     FROM schedules s
     LEFT JOIN appointments a
        ON a.schedule_id = s.id
        AND a.status NOT IN ("rejected", "cancelled")
     LEFT JOIN patients p
        ON p.id = a.patient_id
     LEFT JOIN users patient_user
        ON patient_user.id = p.user_id
     WHERE s.doctor_id = :doctor_id
     ORDER BY
        s.available_date DESC,
        s.start_time DESC'
);

$schedulesStmt->execute([
    'doctor_id' => $doctorId,
]);

$schedules = $schedulesStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">

    <div class="page-header">
        <div>
            <h1>My Schedules</h1>

            <p>
                View your appointment schedules and their availability.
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
            <p class="stat-label">Total Schedules</p>

            <div class="stat-number">
                <?= $totalSchedules ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">Available</p>

            <div class="stat-number">
                <?= $availableSchedules ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">Booked</p>

            <div class="stat-number">
                <?= $bookedSchedules ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">Unavailable</p>

            <div class="stat-number">
                <?= $unavailableSchedules ?>
            </div>
        </div>

    </div>

    <section class="card">

        <div class="card-header">
            <div>
                <h3>Schedule Records</h3>

                <p>
                    All appointment time slots assigned to your account.
                </p>
            </div>
        </div>

        <?php if ($schedules): ?>

            <div class="table-wrapper">
                <table class="table">

                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Start Time</th>
                            <th>End Time</th>
                            <th>Schedule Status</th>
                            <th>Patient</th>
                            <th>Appointment Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($schedules as $schedule): ?>

                            <tr>
                                <td>
                                    <?= e($schedule['available_date']) ?>
                                </td>

                                <td>
                                    <?= e(
                                        date(
                                            'h:i A',
                                            strtotime($schedule['start_time'])
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <?= e(
                                        date(
                                            'h:i A',
                                            strtotime($schedule['end_time'])
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <span
                                        class="badge badge-<?= e($schedule['status']) ?>"
                                    >
                                        <?= e(formatStatus($schedule['status'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($schedule['patient_name']): ?>

                                        <strong>
                                            <?= e($schedule['patient_name']) ?>
                                        </strong>

                                        <br>

                                        <span class="text-muted">
                                            <?= e($schedule['patient_phone']) ?>
                                        </span>

                                    <?php else: ?>

                                        <span class="text-muted">
                                            No patient
                                        </span>

                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ($schedule['appointment_status']): ?>

                                        <span
                                            class="badge badge-<?= e($schedule['appointment_status']) ?>"
                                        >
                                            <?= e(
                                                formatStatus(
                                                    $schedule['appointment_status']
                                                )
                                            ) ?>
                                        </span>

                                    <?php else: ?>

                                        <span class="text-muted">
                                            No appointment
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
                <h3>No schedules found</h3>

                <p>
                    Your schedules will appear after the administrator adds them.
                </p>
            </div>

        <?php endif; ?>

    </section>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>