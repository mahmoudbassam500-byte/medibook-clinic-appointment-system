<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('patient');

$pageTitle = 'Doctors';

$selectedDepartment = isset($_GET['department'])
    ? (int) $_GET['department']
    : 0;

$departmentsStmt = $pdo->query(
    'SELECT id, department_name
     FROM departments
     ORDER BY department_name ASC'
);

$departments = $departmentsStmt->fetchAll();

$sql = '
    SELECT
        d.id AS doctor_id,
        u.full_name,
        u.email,
        u.phone,
        d.specialization,
        d.license_number,
        d.bio,
        dep.id AS department_id,
        dep.department_name,
        COUNT(
            CASE
                WHEN s.status = "available"
                 AND s.available_date >= CURDATE()
                THEN 1
            END
        ) AS available_slots
    FROM doctors d
    INNER JOIN users u
        ON u.id = d.user_id
    INNER JOIN departments dep
        ON dep.id = d.department_id
    LEFT JOIN schedules s
        ON s.doctor_id = d.id
    WHERE u.status = "active"
';

$params = [];

if ($selectedDepartment > 0) {
    $sql .= ' AND dep.id = :department_id';

    $params['department_id'] = $selectedDepartment;
}

$sql .= '
    GROUP BY
        d.id,
        u.full_name,
        u.email,
        u.phone,
        d.specialization,
        d.license_number,
        d.bio,
        dep.id,
        dep.department_name
    ORDER BY u.full_name ASC
';

$doctorsStmt = $pdo->prepare($sql);
$doctorsStmt->execute($params);

$doctors = $doctorsStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">

    <div class="page-header">
        <div>
            <h1>Doctors and Schedules</h1>

            <p>
                Browse registered doctors and select a suitable
                appointment time.
            </p>
        </div>

        <a
            class="btn btn-light"
            href="<?= BASE_URL ?>/patient/dashboard.php"
        >
            Back to Dashboard
        </a>
    </div>

    <section class="card mb-3">

        <form
            method="GET"
            action="<?= BASE_URL ?>/patient/doctors.php"
        >
            <div class="form-row">

                <div class="form-group">
                    <label
                        class="form-label"
                        for="department"
                    >
                        Filter by Department
                    </label>

                    <select
                        class="form-control"
                        id="department"
                        name="department"
                    >
                        <option value="0">
                            All Departments
                        </option>

                        <?php foreach ($departments as $department): ?>
                            <option
                                value="<?= (int) $department['id'] ?>"
                                <?= $selectedDepartment ===
                                    (int) $department['id']
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= e($department['department_name']) ?>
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
                        href="<?= BASE_URL ?>/patient/doctors.php"
                    >
                        Clear
                    </a>
                </div>

            </div>
        </form>

    </section>

    <?php if ($doctors): ?>

        <div class="grid grid-3">

            <?php foreach ($doctors as $doctor): ?>

                <article class="card doctor-card">

                    <div class="doctor-avatar">
                        <?= e(
                            strtoupper(
                                substr($doctor['full_name'], 0, 1)
                            )
                        ) ?>
                    </div>

                    <h3>
                        Dr. <?= e($doctor['full_name']) ?>
                    </h3>

                    <p class="doctor-meta">
                        <strong>
                            <?= e($doctor['specialization']) ?>
                        </strong>

                        <br>

                        <?= e($doctor['department_name']) ?>
                    </p>

                    <?php if (!empty($doctor['bio'])): ?>
                        <p>
                            <?= e($doctor['bio']) ?>
                        </p>
                    <?php else: ?>
                        <p>
                            Doctor information and available clinic
                            schedules are shown in the MediBook system.
                        </p>
                    <?php endif; ?>

                    <div class="card-footer">

                        <p class="mb-2">
                            <strong>Available Slots:</strong>

                            <span
                                class="badge <?= (int) $doctor['available_slots'] > 0
                                    ? 'badge-available'
                                    : 'badge-unavailable' ?>"
                            >
                                <?= (int) $doctor['available_slots'] ?>
                            </span>
                        </p>

                        <a
                            class="btn btn-primary btn-block"
                            href="<?= BASE_URL ?>/patient/book.php?doctor_id=<?= (int) $doctor['doctor_id'] ?>"
                        >
                            View Available Times
                        </a>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty-state">

            <h3>No doctors available yet</h3>

            <p>
                Doctors will appear here after they are added by
                the clinic administrator.
            </p>

            <?php if ($selectedDepartment > 0): ?>
                <a
                    class="btn btn-light"
                    href="<?= BASE_URL ?>/patient/doctors.php"
                >
                    View All Departments
                </a>
            <?php endif; ?>

        </div>

    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>