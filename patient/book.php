<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('patient');

$pageTitle = 'Book Appointment';
$userId = (int) $_SESSION['user_id'];
$errors = [];

$doctorId = isset($_GET['doctor_id'])
    ? (int) $_GET['doctor_id']
    : (int) ($_POST['doctor_id'] ?? 0);

if ($doctorId <= 0) {
    setFlash('error', 'Please select a doctor first.');
    redirect('patient/doctors.php');
}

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
     WHERE d.id = :doctor_id
       AND u.status = "active"
     LIMIT 1'
);

$doctorStmt->execute([
    'doctor_id' => $doctorId,
]);

$doctor = $doctorStmt->fetch();

if (!$doctor) {
    setFlash('error', 'The selected doctor was not found.');
    redirect('patient/doctors.php');
}

if (isPostRequest()) {
    $scheduleId = (int) ($_POST['schedule_id'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');

    if ($scheduleId <= 0) {
        $errors['schedule_id'] =
            'Please select an available appointment time.';
    }

    if (strlen($notes) > 1000) {
        $errors['notes'] =
            'Notes cannot contain more than 1000 characters.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $scheduleStmt = $pdo->prepare(
                'SELECT
                    s.id,
                    s.doctor_id,
                    s.available_date,
                    s.start_time,
                    s.end_time,
                    s.status,
                    d.user_id AS doctor_user_id,
                    u.full_name AS doctor_name
                 FROM schedules s
                 INNER JOIN doctors d
                    ON d.id = s.doctor_id
                 INNER JOIN users u
                    ON u.id = d.user_id
                 WHERE s.id = :schedule_id
                   AND s.doctor_id = :doctor_id
                 LIMIT 1
                 FOR UPDATE'
            );

            $scheduleStmt->execute([
                'schedule_id' => $scheduleId,
                'doctor_id' => $doctorId,
            ]);

            $schedule = $scheduleStmt->fetch();

            if (!$schedule) {
                throw new RuntimeException(
                    'The selected schedule was not found.'
                );
            }

            if ($schedule['status'] !== 'available') {
                throw new RuntimeException(
                    'This appointment time is no longer available.'
                );
            }

            if ($schedule['available_date'] < date('Y-m-d')) {
                throw new RuntimeException(
                    'This appointment date has already passed.'
                );
            }

            $existingAppointmentStmt = $pdo->prepare(
                "SELECT id
                 FROM appointments
                 WHERE schedule_id = :schedule_id
                   AND status IN ('pending', 'approved', 'completed')
                 LIMIT 1"
            );

            $existingAppointmentStmt->execute([
                'schedule_id' => $scheduleId,
            ]);

            if ($existingAppointmentStmt->fetch()) {
                throw new RuntimeException(
                    'This appointment time has already been booked.'
                );
            }

            $insertAppointment = $pdo->prepare(
                'INSERT INTO appointments
                    (
                        patient_id,
                        doctor_id,
                        schedule_id,
                        appointment_date,
                        appointment_time,
                        status,
                        notes
                    )
                 VALUES
                    (
                        :patient_id,
                        :doctor_id,
                        :schedule_id,
                        :appointment_date,
                        :appointment_time,
                        :status,
                        :notes
                    )'
            );

            $insertAppointment->execute([
                'patient_id' => $patientId,
                'doctor_id' => $doctorId,
                'schedule_id' => $scheduleId,
                'appointment_date' => $schedule['available_date'],
                'appointment_time' => $schedule['start_time'],
                'status' => 'pending',
                'notes' => $notes !== '' ? $notes : null,
            ]);

            $updateSchedule = $pdo->prepare(
                "UPDATE schedules
                 SET status = 'booked'
                 WHERE id = :schedule_id"
            );

            $updateSchedule->execute([
                'schedule_id' => $scheduleId,
            ]);

            $patientNotification = $pdo->prepare(
                'INSERT INTO notifications
                    (user_id, title, message)
                 VALUES
                    (:user_id, :title, :message)'
            );

            $patientNotification->execute([
                'user_id' => $userId,
                'title' => 'Appointment Request Submitted',
                'message' =>
                    'Your appointment request with Dr. ' .
                    $schedule['doctor_name'] .
                    ' was submitted successfully.',
            ]);

            $doctorNotification = $pdo->prepare(
                'INSERT INTO notifications
                    (user_id, title, message)
                 VALUES
                    (:user_id, :title, :message)'
            );

            $doctorNotification->execute([
                'user_id' => $schedule['doctor_user_id'],
                'title' => 'New Appointment Request',
                'message' =>
                    'A patient submitted a new appointment request for ' .
                    $schedule['available_date'] .
                    ' at ' .
                    date(
                        'h:i A',
                        strtotime($schedule['start_time'])
                    ) .
                    '.',
            ]);

            $adminsStmt = $pdo->query(
                "SELECT id
                 FROM users
                 WHERE role = 'admin'
                   AND status = 'active'"
            );

            $adminIds = $adminsStmt->fetchAll();

            $adminNotification = $pdo->prepare(
                'INSERT INTO notifications
                    (user_id, title, message)
                 VALUES
                    (:user_id, :title, :message)'
            );

            foreach ($adminIds as $admin) {
                $adminNotification->execute([
                    'user_id' => $admin['id'],
                    'title' => 'New Appointment Request',
                    'message' =>
                        'A new appointment request was submitted with Dr. ' .
                        $schedule['doctor_name'] .
                        '.',
                ]);
            }

            $pdo->commit();

            setFlash(
                'success',
                'Your appointment request was submitted successfully.'
            );

            redirect('patient/appointments.php');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors['general'] = $exception->getMessage();
        }
    }
}

$schedulesStmt = $pdo->prepare(
    'SELECT
        id,
        available_date,
        start_time,
        end_time,
        status
     FROM schedules
     WHERE doctor_id = :doctor_id
       AND status = "available"
       AND available_date >= CURDATE()
     ORDER BY
        available_date ASC,
        start_time ASC'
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
            <h1>Book Appointment</h1>

            <p>
                Select an available time with
                Dr. <?= e($doctor['full_name']) ?>.
            </p>
        </div>

        <a
            class="btn btn-light"
            href="<?= BASE_URL ?>/patient/doctors.php"
        >
            Back to Doctors
        </a>
    </div>

    <div class="grid grid-2">

        <section class="card">

            <div class="doctor-avatar">
                <?= e(
                    strtoupper(
                        substr($doctor['full_name'], 0, 1)
                    )
                ) ?>
            </div>

            <h2>
                Dr. <?= e($doctor['full_name']) ?>
            </h2>

            <p class="doctor-meta">
                <strong>
                    <?= e($doctor['specialization']) ?>
                </strong>

                <br>

                <?= e($doctor['department_name']) ?>
            </p>

            <p>
                <?= $doctor['bio']
                    ? e($doctor['bio'])
                    : 'Doctor information is available through the MediBook clinic system.' ?>
            </p>

            <div class="card-footer">
                <p>
                    <strong>Phone:</strong>
                    <?= e($doctor['phone']) ?>
                </p>

                <?php if ($doctor['license_number']): ?>
                    <p class="mt-1">
                        <strong>License Number:</strong>
                        <?= e($doctor['license_number']) ?>
                    </p>
                <?php endif; ?>
            </div>

        </section>

        <section class="card">

            <div class="card-header">
                <div>
                    <h3>Available Appointment Times</h3>

                    <p>
                        Choose one available schedule and submit your request.
                    </p>
                </div>
            </div>

            <?php if (isset($errors['general'])): ?>
                <div class="alert alert-error">
                    <?= e($errors['general']) ?>
                </div>
            <?php endif; ?>

            <?php if ($schedules): ?>

                <form method="POST">

                    <input
                        type="hidden"
                        name="doctor_id"
                        value="<?= (int) $doctorId ?>"
                    >

                    <div class="form-group">
                        <label
                            class="form-label"
                            for="schedule_id"
                        >
                            Appointment Time
                        </label>

                        <select
                            class="form-control"
                            id="schedule_id"
                            name="schedule_id"
                        >
                            <option value="">
                                Select an available time
                            </option>

                            <?php foreach ($schedules as $schedule): ?>
                                <option
                                    value="<?= (int) $schedule['id'] ?>"
                                    <?= (int) ($_POST['schedule_id'] ?? 0)
                                        === (int) $schedule['id']
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= e($schedule['available_date']) ?>
                                    |
                                    <?= e(
                                        date(
                                            'h:i A',
                                            strtotime($schedule['start_time'])
                                        )
                                    ) ?>
                                    -
                                    <?= e(
                                        date(
                                            'h:i A',
                                            strtotime($schedule['end_time'])
                                        )
                                    ) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <?php if (isset($errors['schedule_id'])): ?>
                            <span class="form-error">
                                <?= e($errors['schedule_id']) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label
                            class="form-label"
                            for="notes"
                        >
                            Notes
                        </label>

                        <textarea
                            class="form-control"
                            id="notes"
                            name="notes"
                            placeholder="Describe the reason for your visit or add optional notes"
                        ><?= old('notes') ?></textarea>

                        <?php if (isset($errors['notes'])): ?>
                            <span class="form-error">
                                <?= e($errors['notes']) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <button
                        class="btn btn-primary btn-block"
                        type="submit"
                    >
                        Submit Appointment Request
                    </button>

                </form>

            <?php else: ?>

                <div class="empty-state">
                    <h3>No available schedules</h3>

                    <p>
                        This doctor does not currently have an available
                        appointment time.
                    </p>

                    <a
                        class="btn btn-light"
                        href="<?= BASE_URL ?>/patient/doctors.php"
                    >
                        View Other Doctors
                    </a>
                </div>

            <?php endif; ?>

        </section>

    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>