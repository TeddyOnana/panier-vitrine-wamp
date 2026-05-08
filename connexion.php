<?php
// connexion.php
// Connexion à la base de données MySQL avec WAMP.

$serveur = "localhost";
$baseDeDonnees = "maison_ted";
$utilisateur = "root";
$motDePasse = "";

try {
    $connexion = new PDO(
        "mysql:host=$serveur;dbname=$baseDeDonnees;charset=utf8mb4",
        $utilisateur,
        $motDePasse
    );

    $connexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $erreur) {
    die("Erreur de connexion à la base de données : " . $erreur->getMessage());
}
?>
