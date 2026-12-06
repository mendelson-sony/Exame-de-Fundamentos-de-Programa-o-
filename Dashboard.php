<?php
require_once 'php/auth.php';
$auth = new Auth();
$auth->requireAuth();

$nivel = $auth->getUserNivel();

// Redirecionar para dashboard específico baseado no nível
switch($nivel) {
    case 3: // Admin
        header('Location: admin.php');
        break;
    case 2: // Professor
        header('Location: professor.php');
        break;
    case 1: // Estudante
    default:
        header('Location: estudante.php');
        break;
}
exit;
?>