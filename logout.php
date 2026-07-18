<?php

require_once __DIR__ . '/includes/functions.php';

logoutUser();

setFlash('success', 'You have logged out successfully.');

redirect('login.php');