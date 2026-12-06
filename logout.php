<?php
/**
 * DUO PLAY - Logout Handler
 */
require_once __DIR__ . '/includes/auth.php';

Auth::logout();
header('Location: /login.php');
exit;

