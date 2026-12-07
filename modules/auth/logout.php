<?php
/**
 * modules/auth/logout.php
 * Cierra la sesión y regresa al login.
 */
require_once __DIR__ . '/../../includes/auth.php';

logout();
redirigir('/modules/auth/login.php');
