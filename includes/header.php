<?php

require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'MediBook';
$currentUser = currentUser();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?> | MediBook</title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="container navbar-content">

        <a class="brand" href="<?= BASE_URL ?>/index.php">
            <span class="brand-icon">M</span>
            <span>MediBook</span>
        </a>

        <ul class="nav-links">
            <li>
                <a href="<?= BASE_URL ?>/index.php">Home</a>
            </li>

            <?php if (!$currentUser): ?>
                <li>
                    <a href="<?= BASE_URL ?>/login.php">Login</a>
                </li>

                <li>
                    <a class="btn btn-primary" href="<?= BASE_URL ?>/register.php">
                        Create Account
                    </a>
                </li>
            <?php else: ?>

                <?php if ($currentUser['role'] === 'admin'): ?>
                    <li>
                        <a href="<?= BASE_URL ?>/admin/dashboard.php">
                            Admin Dashboard
                        </a>
                    </li>
                <?php elseif ($currentUser['role'] === 'doctor'): ?>
                    <li>
                        <a href="<?= BASE_URL ?>/doctor/dashboard.php">
                            Doctor Dashboard
                        </a>
                    </li>
                <?php elseif ($currentUser['role'] === 'patient'): ?>
                    <li>
                        <a href="<?= BASE_URL ?>/patient/dashboard.php">
                            Patient Dashboard
                        </a>
                    </li>
                <?php endif; ?>

                <li>
                    <a href="<?= BASE_URL ?>/notifications.php">
                        Notifications
                    </a>
                </li>

                <li>
                    <a class="btn btn-light" href="<?= BASE_URL ?>/logout.php">
                        Logout
                    </a>
                </li>

            <?php endif; ?>
        </ul>

    </div>
</nav>

<main class="main-content">

    <div class="container">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>
    </div>