<?php
session_start();

// Expiração de sessão após 30 minutos de inatividade
$timeout = 1800;
if (isset($_SESSION['ultimo_acesso']) && (time() - $_SESSION['ultimo_acesso']) > $timeout) {
    session_unset();
    session_destroy();
    header("Location: login.php?expirado=1");
    exit;
}
$_SESSION['ultimo_acesso'] = time();

if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

if (isset($tipo_requerido)) {
    $tipos = is_array($tipo_requerido) ? $tipo_requerido : [$tipo_requerido];
    if (!in_array($_SESSION['tipo'], $tipos)) {
        header("Location: login.php");
        exit;
    }
}
?>