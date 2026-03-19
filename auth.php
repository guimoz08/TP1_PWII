<?php
session_start();

// Impede o navegador de reutilizar páginas autenticadas após logout.
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");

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

echo '<script>
window.addEventListener("pageshow", function (event) {
    if (event.persisted) {
        window.location.reload();
    }
});
</script>';
?>
