<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

Auth::logout();
flashSet('success', 'You have been logged out successfully.');
redirect(BASE_URL . 'login.php');
