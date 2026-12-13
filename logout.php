<?php
require_once __DIR__ . '/includes/auth.php';
if ($u = current_user()) log_activity($u['id'], 'LOGOUT', $u['username']);
$_SESSION = []; session_destroy();
header('Location: login.php');
