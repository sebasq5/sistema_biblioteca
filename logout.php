<?php
/**
 * logout.php - Cierra sesión y redirige a login
 */
require_once __DIR__ . '/includes/auth.php';
logout();
header('Location: /biblioteca_pucesa/login.php');
exit;