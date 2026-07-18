<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

$pageTitle = 'Admin Dashboard';

$totalDoctors = (int) $pdo
    ->query('SELECT COUNT(*) FROM doctors')
    ->fetchColumn();

$totalPatients = (int) $pdo
    ->query('SELECT COUNT(*) FROM patients')
    ->fetchColumn();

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

$totalSchedules = (int) $pdo
    ->query('SELECT COUNT(*) FROM schedules')
    ->fetchColumn();

$totalDepartments = (int) $pdo
    ->query('SELECT COUNT(*) FROM departments')
    ->fetchColumn();

$latestAppointmentsStmt = $pdo->query(
    'SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.status,
        a.created_at,
        patient_user.full_name AS patient_name,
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
     ORDER BY a.created_at DESC
     LIMIT 5'
);

$latestAppointments = $latestAppointmentsStmt->fetchAll();

$latestDoctorsStmt = $pdo->query(
    'SELECT
        d.id,
        u.full_name,
        u.email,
        u.phone,
        u.status,
        d.specialization,
        dep.department_name
     FROM doctors d
     INNER JOIN users u
        ON u.id = d.user_id
     INNER JOIN departments dep
        ON dep.id = d.department_id
     ORDER BY d.id DESC
     LIMIT 5'
);

$latestDoctors = $latestDoctorsStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">

    <div class="page-header">
        <div>
            <h1>Admin Dashboard</h1>

            <p>
                Welcome, <?= e($_SESSION['user_name']) ?>.
                Manage the MediBook clinic system from this dashboard.
            </p>
        </div>

        <a
            class="btn btn-primary"
            href="<?= BASE_URL ?>/admin/doctors.php"
        >
            Manage Doctors
        </a>
    </div>

    <div class="grid grid-3 mb-3">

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
                Registered Patients
            </p>

            <div class="stat-number">
                <?= $totalPatients ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">
                Total Appointments
            </p>

            <div class="stat-number">
                <?= $totalAppointments ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">
                Pending Appointments
            </p>

            <div class="stat-number">
                <?= $pendingAppointments ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">
                Doctor Schedules
            </p>

            <div class="stat-number">
                <?= $totalSchedules ?>
            </div>
        </div>

        <div class="card stat-card">
            <p class="stat-label">
                Medical Departments
            </p>

            <div class="stat-number">
                <?= $totalDepartments ?>
            </div>
        </div>

    </div>

    <section class="card mb-3">

        <div class="card-header">
            <div>
                <h3>Quick Management</h3>

                <p>
                    Access the main administrator functions.
                </p>
            </div>
        </div>

        <div class="grid grid-3">

            <a
                class="btn btn-primary btn-block"
                href="<?= BASE_URL ?>/admin/doctors.php"
            >
                Manage Doctors
            </a>

            <a
                class="btn btn-secondary btn-block"
                href="<?= BASE_URL ?>/admin/patients.php"
            >
                View Patients
            </a>

            <a
                class="btn btn-warning btn-block"
                href="<?= BASE_URL ?>/admin/appointments.php"
            >
                Manage Appointments
            </a>

            <a
                class="btn btn-success btn-block"
                href="<?= BASE_URL ?>/admin/schedules.php"
            >
                Manage Schedules
            </a>

            <a
                class="btn btn-light btn-block"
                href="<?= BASE_URL ?>/admin/departments.php"
            >
                Manage Departments
            </a>

            <a
                class="btn btn-light btn-block"
                href="<?= BASE_URL ?>/index.php"
            >
                View Website
            </a>

        </div>

    </section>

    <section class="card mb-3">

        <div class="card-header">
            <div>
                <h3>Recent Appointments</h3>

                <p>
                    The five most recently created appointments.
                </p>
            </div>

            <a
                class="btn btn-light btn-sm"
                href="<?= BASE_URL ?>/admin/appointments.php"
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
                                    <?= e($appointment['patient_name']) ?>
                                </td>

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
                    Appointment requests will appear here after patients
                    start booking.
                </p>
            </div>

        <?php endif; ?>

    </section>

    <section class="card">

        <div class="card-header">
            <div>
                <h3>Recently Added Doctors</h3>

                <p>
                    The latest doctors registered in the system.
                </p>
            </div>

            <a
                class="btn btn-light btn-sm"
                href="<?= BASE_URL ?>/admin/doctors.php"
            >
                View All
            </a>
        </div>

        <?php if ($latestDoctors): ?>

            <div class="table-wrapper">
                <table class="table">

                    <thead>
                        <tr>
                            <th>Doctor</th>
                            <th>Department</th>
                            <th>Specialization</th>
                            <th>Phone</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($latestDoctors as $doctor): ?>

                            <tr>
                                <td>
                                    <strong>
                                        Dr. <?= e($doctor['full_name']) ?>
                                    </strong>

                                    <br>

                                    <span class="text-muted">
                                        <?= e($doctor['email']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= e($doctor['department_name']) ?>
                                </td>

                                <td>
                                    <?= e($doctor['specialization']) ?>
                                </td>

                                <td>
                                    <?= e($doctor['phone']) ?>
                                </td>

                                <td>
                                    <span
                                        class="badge badge-<?= e($doctor['status']) ?>"
                                    >
                                        <?= e(
                                            formatStatus(
                                                $doctor['status']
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
                <h3>No doctors added yet</h3>

                <p>
                    Add the first clinic doctor to begin creating schedules.
                </p>

                <a
                    class="btn btn-primary"
                    href="<?= BASE_URL ?>/admin/doctors.php"
                >
                    Add Doctor
                </a>
            </div>

        <?php endif; ?>

    </section>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>