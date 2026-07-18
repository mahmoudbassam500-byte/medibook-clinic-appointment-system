<?php

require_once __DIR__ . '/config/db.php';

$pageTitle = 'Home';

$departmentsStmt = $pdo->query(
    'SELECT id, department_name, description
     FROM departments
     ORDER BY department_name ASC'
);

$departments = $departmentsStmt->fetchAll();

$totalDepartments = (int) $pdo
    ->query('SELECT COUNT(*) FROM departments')
    ->fetchColumn();

$totalDoctors = (int) $pdo
    ->query('SELECT COUNT(*) FROM doctors')
    ->fetchColumn();

$totalAppointments = (int) $pdo
    ->query('SELECT COUNT(*) FROM appointments')
    ->fetchColumn();

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container hero-content">

        <div>
            <span class="hero-badge">
                Online Clinic Appointment System
            </span>

            <h1>
                Book your medical appointment easily with MediBook
            </h1>

            <p>
                MediBook helps patients find doctors, view available
                schedules, and request appointments online. It also helps
                clinics manage doctors, patients, schedules, and appointment
                records from one organized system.
            </p>

            <div class="hero-actions">
                <?php if (!$currentUser): ?>
                    <a class="btn btn-primary"
                       href="<?= BASE_URL ?>/register.php">
                        Create Patient Account
                    </a>

                    <a class="btn btn-outline"
                       href="<?= BASE_URL ?>/login.php">
                        Login
                    </a>
                <?php elseif ($currentUser['role'] === 'patient'): ?>
                    <a class="btn btn-primary"
                       href="<?= BASE_URL ?>/patient/doctors.php">
                        Browse Doctors
                    </a>

                    <a class="btn btn-outline"
                       href="<?= BASE_URL ?>/patient/appointments.php">
                        My Appointments
                    </a>
                <?php elseif ($currentUser['role'] === 'doctor'): ?>
                    <a class="btn btn-primary"
                       href="<?= BASE_URL ?>/doctor/dashboard.php">
                        Open Doctor Dashboard
                    </a>
                <?php elseif ($currentUser['role'] === 'admin'): ?>
                    <a class="btn btn-primary"
                       href="<?= BASE_URL ?>/admin/dashboard.php">
                        Open Admin Dashboard
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="hero-card">
            <h3>Why use MediBook?</h3>

            <div class="hero-feature">
                <span class="feature-icon">1</span>

                <div>
                    <strong>Simple appointment booking</strong>
                    <p>
                        Select a doctor, date, and available time without
                        visiting the clinic.
                    </p>
                </div>
            </div>

            <div class="hero-feature">
                <span class="feature-icon">2</span>

                <div>
                    <strong>Organized schedules</strong>
                    <p>
                        Doctors and clinic administrators can manage appointment
                        schedules clearly.
                    </p>
                </div>
            </div>

            <div class="hero-feature">
                <span class="feature-icon">3</span>

                <div>
                    <strong>Appointment status updates</strong>
                    <p>
                        Patients can follow whether an appointment is pending,
                        approved, rejected, or cancelled.
                    </p>
                </div>
            </div>
        </div>

    </div>
</section>

<section class="section">
    <div class="container">

        <div class="section-header">
            <h2>System Overview</h2>

            <p>
                MediBook provides the main tools needed to organize clinic
                appointment services.
            </p>
        </div>

        <div class="grid grid-3">

            <div class="card stat-card">
                <p class="stat-label">Medical Departments</p>
                <div class="stat-number">
                    <?= $totalDepartments ?>
                </div>
            </div>

            <div class="card stat-card">
                <p class="stat-label">Registered Doctors</p>
                <div class="stat-number">
                    <?= $totalDoctors ?>
                </div>
            </div>

            <div class="card stat-card">
                <p class="stat-label">Appointment Records</p>
                <div class="stat-number">
                    <?= $totalAppointments ?>
                </div>
            </div>

        </div>
    </div>
</section>

<section class="section">
    <div class="container">

        <div class="section-header">
            <h2>Medical Departments</h2>

            <p>
                Browse the main medical departments currently available in the
                MediBook system.
            </p>
        </div>

        <?php if ($departments): ?>
            <div class="grid grid-3">

                <?php foreach ($departments as $department): ?>
                    <article class="card">
                        <div class="feature-icon mb-2">
                            +
                        </div>

                        <h3>
                            <?= e($department['department_name']) ?>
                        </h3>

                        <p>
                            <?= e($department['description']) ?>
                        </p>
                    </article>
                <?php endforeach; ?>

            </div>
        <?php else: ?>
            <div class="empty-state">
                <h3>No departments available</h3>
                <p>
                    Medical departments will appear here after they are added.
                </p>
            </div>
        <?php endif; ?>

    </div>
</section>

<section class="section">
    <div class="container">

        <div class="card">
            <div class="grid grid-2 items-center">

                <div>
                    <h2>Ready to book an appointment?</h2>

                    <p class="mt-1">
                        Create a patient account, browse available doctors,
                        choose a suitable schedule, and send your appointment
                        request.
                    </p>
                </div>

                <div class="text-right">
                    <?php if (!$currentUser): ?>
                        <a class="btn btn-primary"
                           href="<?= BASE_URL ?>/register.php">
                            Get Started
                        </a>
                    <?php elseif ($currentUser['role'] === 'patient'): ?>
                        <a class="btn btn-primary"
                           href="<?= BASE_URL ?>/patient/doctors.php">
                            Browse Doctors
                        </a>
                    <?php else: ?>
                        <a class="btn btn-primary"
                           href="<?= BASE_URL ?>/index.php">
                            MediBook Home
                        </a>
                    <?php endif; ?>
                </div>

            </div>
        </div>

    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>