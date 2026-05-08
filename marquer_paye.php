<?php
// marquer_paye.php
// Ce fichier permet de marquer manuellement un paiement comme "payé".
// Il est appelé depuis le formulaire de la page admin_paiements.php.
//
// Exemple d'utilisation :
// Dans admin_paiements.php, quand l'administrateur clique sur "Marquer payé",
// le formulaire envoie paiement_id vers cette page.
//
// Important :
// Ce fichier est utile pour les tests WAMP ou les paiements manuels.
// En production, il faudra protéger cette page avec une authentification admin.


// Connexion à la base de données.
// Le fichier connexion.php doit créer une variable $connexion avec PDO.

session_start();

if (!isset($_SESSION["utilisateur_id"])) {
    $_SESSION["retour_apres_connexion"] = "admin_paiements.php";
    header("Location: connexion_utilisateur.php");
    exit;
}

if (($_SESSION["utilisateur_role"] ?? "") !== "admin") {
    header("Location: index.php");
    exit;
}

require_once "connexion.php";


// On vérifie que la page est appelée avec la méthode POST.
// Cela évite qu'un utilisateur ouvre directement cette page dans le navigateur.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: admin_paiements.php");
    exit;
}


// Récupération de l'ID du paiement envoyé par le formulaire.
// On convertit en entier pour éviter les valeurs dangereuses.
$paiementId = (int) ($_POST["paiement_id"] ?? 0);


// Si l'ID est vide ou invalide, on arrête le script.
if ($paiementId <= 0) {
    die("Paiement invalide.");
}


// On vérifie que le paiement existe bien dans la table paiements.
// On récupère aussi commande_id pour pouvoir mettre à jour la commande liée.
$requete = $connexion->prepare("
    SELECT commande_id 
    FROM paiements 
    WHERE id = :id
");


// Exécution de la requête avec l'ID du paiement.
$requete->execute([
    ":id" => $paiementId
]);


// Récupération du paiement trouvé.
$paiement = $requete->fetch(PDO::FETCH_ASSOC);


// Si aucun paiement n'a été trouvé, on arrête le script.
if (!$paiement) {
    die("Paiement introuvable.");
}


try {
    // Début de transaction.
    // On va modifier deux tables :
    // 1. paiements
    // 2. commandes_panier
    //
    // La transaction permet de garantir que les deux modifications réussissent ensemble.
    // Si une erreur arrive, tout est annulé.
    $connexion->beginTransaction();


    // Mise à jour du statut dans la table paiements.
    // Le paiement devient "paye".
    $connexion->prepare("
        UPDATE paiements 
        SET statut = 'paye' 
        WHERE id = :id
    ")->execute([
        ":id" => $paiementId
    ]);


    // Mise à jour du statut dans la table commandes_panier.
    // La commande liée devient aussi "paye".
    //
    // On utilise commande_id récupéré depuis la table paiements.
    $connexion->prepare("
        UPDATE commandes_panier 
        SET statut_paiement = 'paye' 
        WHERE id = :id
    ")->execute([
        ":id" => $paiement["commande_id"]
    ]);


    // Si les deux mises à jour ont réussi, on valide la transaction.
    $connexion->commit();

} catch (PDOException $erreur) {
    // Si une erreur arrive, on annule toutes les modifications.
    $connexion->rollBack();

    // On affiche l'erreur.
    die("Erreur : " . $erreur->getMessage());
}


// Après la mise à jour, on retourne vers la page admin des paiements.
header("Location: admin_paiements.php");
exit;
?>