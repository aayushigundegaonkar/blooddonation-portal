<?php
require_once __DIR__ . '/config/auth.php';

unset($_SESSION['donor_id'], $_SESSION['donor_name']);
session_regenerate_id(true);
set_flash('info', 'You have been logged out.');
header('Location: index.php');
exit;
