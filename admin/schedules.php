<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

$pageTitle = 'Manage Schedules';
$errors = [];

$doctorsStmt = $pdo->query(
    'SELECT
        d.id AS doctor_id,
        u.full_name,
        d.specialization,
        dep.department_name
     FROM doctors d
     INNER JOIN users u ON u.id = d.user_id
     INNER JOIN departments dep ON dep.id = d.department_id
     WHERE u.status = "active"
     ORDER BY u.full_name ASC'
);

$doctors = $doctorsStmt->fetchAll();

if (isPostRequest()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $doctorId = (int) ($_POST['doctor_id'] ?? 0);
        $availableDate = trim($_POST['available_date'] ?? '');
        $startTime = trim($_POST['start_time'] ?? '');
        $endTime = trim($_POST['end_time'] ?? '');

        if ($doctorId <= 0) {
            $errors['doctor_id'] = 'Please select a doctor.';
        }

        if ($availableDate === '') {
            $errors['available_date'] = 'Available date is required.';
        } elseif ($availableDate < date('Y-m-d')) {
            $errors['available_date'] =
                'The schedule date cannot be in the past.';
        }

        if ($startTime === '') {
            $errors['start_time'] = 'Start time is required.';
        }

        if ($endTime === '') {
            $errors['end_time'] = 'End time is required.';
        }

        if (
            $startTime !== '' &&
            $endTime !== '' &&
            $endTime <= $startTime
        ) {
            $errors['end_time'] =
                'End time must be later than start time.';
        }

        if (!isset($errors['doctor_id'])) {
            $doctorCheck = $pdo->prepare(
                'SELECT d.id
                 FROM doctors d
                 INNER JOIN users u ON u.id = d.user_id
                 WHERE d.id = :doctor_id
                   AND u.status = "active"
                 LIMIT 1'
            );

            $doctorCheck->execute([
                'doctor_id' => $doctorId,
            ]);

            if (!$doctorCheck->fetch()) {
                $errors['doctor_id'] =
                    'The selected doctor is not available.';
            }
        }

        if (!$errors) {
            $duplicateCheck = $pdo->prepare(
                'SELECT id
                 FROM schedules
                 WHERE doctor_id = :doctor_id
                   AND available_date = :available_date
                   AND start_time = :start_time
                   AND end_time = :end_time
                 LIMIT 1'
            );

            $duplicateCheck->execute([
                'doctor_id' => $doctorId,
                'available_date' => $availableDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
            ]);

            if ($duplicateCheck->fetch()) {
                $errors['general'] =
                    'This schedule already exists for the selected doctor.';
            }
        }

        if (!$errors) {
            $insertSchedule = $pdo->prepare(
                'INSERT INTO schedules
                    (
                        doctor_id,
                        available_date,
                        start_time,
                        end_time,
                        status
                    )
                 VALUES
                    (
                        :doctor_id,
                        :available_date,
                        :start_time,
                        :end_time,
                        :status
                    )'
            );

            $insertSchedule->execute([
                'doctor_id' => $doctorId,
                'available_date' => $availableDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'status' => 'available',
            ]);

            setFlash(
                'success',
                'Doctor schedule was added successfully.'
            );

            redirect('admin/schedules.php');
        }
    }

    if ($action === 'toggle_status') {
        $scheduleId = (int) ($_POST['schedule_id'] ?? 0);

        $scheduleStmt = $pdo->prepare(
            'SELECT id, status
             FROM schedules
             WHERE id = :schedule_id
             LIMIT 1'
        );

        $scheduleStmt->execute([
            'schedule_id' => $scheduleId,
        ]);

        $schedule = $scheduleStmt->fetch();

        if (!$schedule) {
            setFlash('error', 'Schedule record was not found.');
        } elseif ($schedule['status'] === 'booked') {
            setFlash(
                'error',
                'A booked schedule cannot be changed manually.'
            );
        } else {
            $newStatus =
                $schedule['status'] === 'available'
                    ? 'unavailable'
                    : 'available';

            $updateStmt = $pdo->prepare(
                'UPDATE schedules
                 SET status = :status
                 WHERE id = :schedule_id'
            );

            $updateStmt->execute([
                'status' => $newStatus,
                'schedule_id' => $scheduleId,
            ]);

            setFlash(
                'success',
                'Schedule status was updated successfully.'
            );
        }

        redirect('admin/schedules.php');
    }

    if ($action === 'delete') {
        $scheduleId = (int) ($_POST['schedule_id'] ?? 0);

        $appointmentCheck = $pdo->prepare(
            'SELECT COUNT(*)
             FROM appointments
             WHERE schedule_id = :schedule_id'
        );

        $appointmentCheck->execute([
            'schedule_id' => $scheduleId,
        ]);

        $appointmentCount =
            (int) $appointmentCheck->fetchColumn();

        if ($appointmentCount > 0) {
            setFlash(
                'error',
                'This schedule cannot be deleted because an appointment is connected to it.'
            );
        } else {
            $deleteStmt = $pdo->prepare(
                'DELETE FROM schedules
                 WHERE id = :schedule_id'
            );

            $deleteStmt->execute([
                'schedule_id' => $scheduleId,
            ]);

            setFlash(
                'success',
                'Schedule was deleted successfully.'
            );
        }

        redirect('admin/schedules.php');
    }
}

$schedulesStmt = $pdo->query(
    'SELECT
        s.id AS schedule_id,
        s.available_date,
        s.start_time,
        s.end_time,
        s.status,
        u.full_name AS doctor_name,
        d.specialization,
        dep.department_name
     FROM schedules s
     INNER JOIN doctors d ON d.id = s.doctor_id
     INNER JOIN users u ON u.id = d.user_id
     INNER JOIN departments dep ON dep.id = d.department_id
     ORDER BY
        s.available_date ASC,
        s.start_time ASC'
);

$schedules = $schedulesStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">

    <div class="page-header">
        <div>
            <h1>Manage Doctor Schedules</h1>

            <p>
                Add appointment times and control their availability.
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
                <h3>Add New Schedule</h3>

                <p>
                    Select a doctor, date, start time, and end time.
                </p>
            </div>
        </div>

        <?php if (isset($errors['general'])): ?>
            <div class="alert alert-error">
                <?= e($errors['general']) ?>
            </div>
        <?php endif; ?>

        <?php if (!$doctors): ?>

            <div class="alert alert-warning">
                Add an active doctor before creating schedules.
            </div>

        <?php else: ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="action"
                    value="create"
                >

                <div class="form-group">
                    <label class="form-label" for="doctor_id">
                        Doctor
                    </label>

                    <select
                        class="form-control"
                        id="doctor_id"
                        name="doctor_id"
                    >
                        <option value="">
                            Select doctor
                        </option>

                        <?php foreach ($doctors as $doctor): ?>
                            <option
                                value="<?= (int) $doctor['doctor_id'] ?>"
                                <?= (int) ($_POST['doctor_id'] ?? 0) ===
                                    (int) $doctor['doctor_id']
                                    ? 'selected'
                                    : '' ?>
                            >
                                Dr. <?= e($doctor['full_name']) ?>
                                -
                                <?= e($doctor['specialization']) ?>
                                -
                                <?= e($doctor['department_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <?php if (isset($errors['doctor_id'])): ?>
                        <span class="form-error">
                            <?= e($errors['doctor_id']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="form-row">

                    <div class="form-group">
                        <label
                            class="form-label"
                            for="available_date"
                        >
                            Available Date
                        </label>

                        <input
                            class="form-control"
                            type="date"
                            id="available_date"
                            name="available_date"
                            min="<?= date('Y-m-d') ?>"
                            value="<?= old('available_date') ?>"
                        >

                        <?php if (isset($errors['available_date'])): ?>
                            <span class="form-error">
                                <?= e($errors['available_date']) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="start_time">
                            Start Time
                        </label>

                        <input
                            class="form-control"
                            type="time"
                            id="start_time"
                            name="start_time"
                            value="<?= old('start_time') ?>"
                        >

                        <?php if (isset($errors['start_time'])): ?>
                            <span class="form-error">
                                <?= e($errors['start_time']) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                </div>

                <div class="form-group">
                    <label class="form-label" for="end_time">
                        End Time
                    </label>

                    <input
                        class="form-control"
                        type="time"
                        id="end_time"
                        name="end_time"
                        value="<?= old('end_time') ?>"
                    >

                    <?php if (isset($errors['end_time'])): ?>
                        <span class="form-error">
                            <?= e($errors['end_time']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <button
                    class="btn btn-primary"
                    type="submit"
                >
                    Add Schedule
                </button>

            </form>

        <?php endif; ?>

    </section>

    <section class="card">

        <div class="card-header">
            <div>
                <h3>Doctor Schedules</h3>

                <p>
                    View and manage all appointment time slots.
                </p>
            </div>
        </div>

        <?php if ($schedules): ?>

            <div class="table-wrapper">
                <table class="table">

                    <thead>
                        <tr>
                            <th>Doctor</th>
                            <th>Department</th>
                            <th>Date</th>
                            <th>Start</th>
                            <th>End</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($schedules as $schedule): ?>

                            <tr>
                                <td>
                                    <strong>
                                        Dr. <?= e($schedule['doctor_name']) ?>
                                    </strong>

                                    <br>

                                    <span class="text-muted">
                                        <?= e($schedule['specialization']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= e($schedule['department_name']) ?>
                                </td>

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
                                    <div class="table-actions">

                                        <?php if ($schedule['status'] !== 'booked'): ?>

                                            <form method="POST">
                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="toggle_status"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="schedule_id"
                                                    value="<?= (int) $schedule['schedule_id'] ?>"
                                                >

                                                <button
                                                    class="btn btn-warning btn-sm"
                                                    type="submit"
                                                >
                                                    <?= $schedule['status'] === 'available'
                                                        ? 'Disable'
                                                        : 'Enable' ?>
                                                </button>
                                            </form>

                                        <?php endif; ?>

                                        <form
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this schedule?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete"
                                            >

                                            <input
                                                type="hidden"
                                                name="schedule_id"
                                                value="<?= (int) $schedule['schedule_id'] ?>"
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
                <h3>No schedules added yet</h3>

                <p>
                    Use the form above to add the first doctor schedule.
                </p>
            </div>

        <?php endif; ?>

    </section>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>