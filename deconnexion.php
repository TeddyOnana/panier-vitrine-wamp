<?php
// deconnexion.php
// Cette page déconnecte l'utilisateur.

session_start();

$_SESSION = [];

session_destroy();

header("Location: index.php");
exit;
?>