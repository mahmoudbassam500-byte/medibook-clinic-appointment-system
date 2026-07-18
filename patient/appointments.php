<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('patient');

$pageTitle = 'My Appointments';
$userId = (int) $_SESSION['user_id'];

$patientStmt = $pdo->prepare(
    'SELECT id
     FROM patients
     WHERE user_id = :user_id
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

$patientId = (int) $patient['id'];

if (isPostRequest()) {
    $action = $_POST['action'] ?? '';
    $appointmentId = (int) ($_POST['appointment_id'] ?? 0);

    if ($action === 'cancel' && $appointmentId > 0) {
        try {
            $pdo->beginTransaction();

            $appointmentStmt = $pdo->prepare(
                'SELECT
                    a.id,
                    a.schedule_id,
                    a.status,
                    d.user_id AS doctor_user_id
                 FROM appointments a
                 INNER JOIN doctors d ON d.id = a.doctor_id
                 WHERE a.id = :appointment_id
                   AND a.patient_id = :patient_id
                 LIMIT 1
                 FOR UPDATE'
            );

            $appointmentStmt->execute([
                'appointment_id' => $appointmentId,
                'patient_id' => $patientId,
            ]);

            $appointment = $appointmentStmt->fetch();

            if (!$appointment) {
                throw new RuntimeException('Appointment was not found.');
            }

            if (!in_array(
                $appointment['status'],
                ['pending', 'approved'],
                true
            )) {
                throw new RuntimeException(
                    'This appointment cannot be cancelled.'
                );
            }

            $cancelStmt = $pdo->prepare(
                "UPDATE appointments
                 SET status = 'cancelled'
                 WHERE id = :appointment_id"
            );

            $cancelStmt->execute([
                'appointment_id' => $appointmentId,
            ]);

            $scheduleStmt = $pdo->prepare(
                "UPDATE schedules
                 SET status = 'available'
                 WHERE id = :schedule_id"
            );

            $scheduleStmt->execute([
                'schedule_id' => $appointment['schedule_id'],
            ]);

            $notificationStmt = $pdo->prepare(
                'INSERT INTO notifications
                    (user_id, title, message)
                 VALUES
                    (:user_id, :title, :message)'
            );

            $notificationStmt->execute([
                'user_id' => $appointment['doctor_user_id'],
                'title' => 'Appointment Cancelled',
                'message' =>
                    'A patient has cancelled an appointment.',
            ]);

            $pdo->commit();

            setFlash(
                'success',
                'Your appointment was cancelled successfully.'
            );
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            setFlash(
                'error',
                $exception->getMessage()
            );
        }

        redirect('patient/appointments.php');
    }
}

$appointmentsStmt = $pdo->prepare(
    'SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.status,
        a.notes,
        a.admin_note,
        a.created_at,
        u.full_name AS doctor_name,
        d.specialization,
        dep.department_name
     FROM appointments a
     INNER JOIN doctors d ON d.id = a.doctor_id
     INNER JOIN users u ON u.id = d.user_id
     INNER JOIN departments dep ON dep.id = d.department_id
     WHERE a.patient_id = :patient_id
     ORDER BY
        a.appointment_date DESC,
        a.appointment_time DESC'
);

$appointmentsStmt->execute([
    'patient_id' => $patientId,
]);

$appointments = $appointmentsStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">

    <div class="page-header">
        <div>
            <h1>My Appointments</h1>

            <p>
                View the details and current status of your appointments.
            </p>
        </div>

        <a
            class="btn btn-primary"
            href="<?= BASE_URL ?>/patient/doctors.php"
        >
            Book New Appointment
        </a>
    </div>

    <section class="card">

        <?php if ($appointments): ?>

            <div class="table-wrapper">
                <table class="table">

                    <thead>
                        <tr>
                            <th>Doctor</th>
                            <th>Department</th>
                            <th>Date</th>
                            <th>Time</th>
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
                                        Dr. <?= e($appointment['doctor_name']) ?>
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
                                        <br>

                                        <span class="text-muted">
                                            Admin:
                                            <?= e($appointment['admin_note']) ?>
                                        </span>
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
                                    <?php if (in_array(
                                        $appointment['status'],
                                        ['pending', 'approved'],
                                        true
                                    )): ?>

                                        <form
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to cancel this appointment?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="action"
                                                value="cancel"
                                            >

                                            <input
                                                type="hidden"
                                                name="appointment_id"
                                                value="<?= (int) $appointment['id'] ?>"
                                            >

                                            <button
                                                class="btn btn-danger btn-sm"
                                                type="submit"
                                            >
                                                Cancel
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
                <h3>No appointments yet</h3>

                <p>
                    Browse doctors and select an available appointment time.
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