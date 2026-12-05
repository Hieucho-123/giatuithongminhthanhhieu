<?php
/** Điểm vào ứng dụng: điều hướng theo trạng thái đăng nhập và vai trò. */
require_once __DIR__ . '/includes/auth.php';
if (!isLoggedIn()) redirect('auth/login.php');
redirect(roleHome((string)currentUser()['role']));
