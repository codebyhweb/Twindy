<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

Auth::logout();
jsonSuccess(['redirect' => '/login.php'], 'Logged out successfully');

