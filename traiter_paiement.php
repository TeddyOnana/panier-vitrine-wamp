<?php
// traiter_paiement.php
// NOUVELLE VERSION STRICTE
// Ce fichier simule la validation du paiement avec WAMP.
// Ensuite seulement, il enregistre la commande dans MySQL.

session_start();

require_once "connexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: panier.php");
    exit;
}

if (!isset($_SESSION["commande_a_payer"])) {
    header("Location: panier.php");
    exit;
}

$methodePaiement = trim($_POST["methode_paiement"] ?? "");
$telephonePaiement = trim($_POST["telephone_paiement"] ?? "");
$referenceClient = trim($_POST["reference_client"] ?? "");

$methodesAutorisees = [
    "orange_money",
    "mtn_money",
    "carte_bancaire",
    "virement_bancaire"
];

if (!in_array($methodePaiement, $methodesAutorisees, true)) {
    die("Erreur : méthode de paiement invalide.");
}

if (($methodePaiement === "orange_money" || $methodePaiement === "mtn_money") && $telephonePaiement === "") {
    die("Erreur : le numéro de paiement est obligatoire pour Mobile Money.");
}

$commandeTemporaire = $_SESSION["commande_a_payer"];
$utilisateurId = $_SESSION["utilisateur_id"] ?? null;
$client = $commandeTemporaire["client"];
$articles = $commandeTemporaire["articles"];
$totalCommande = (int) $commandeTemporaire["total"];

// IMPORTANT POUR WAMP : paiement simulé.
// En vrai site, tu dois appeler l'API du prestataire ici.
// Si l'API répond "paiement réussi", alors seulement tu continues l'insertion MySQL.
$paiementEstConfirme = true;

if (!$paiementEstConfirme) {
    die("Paiement non confirmé. La commande n'a pas été enregistrée.");
}

$referencePaiement = "PAY-" . date("YmdHis") . "-" . random_int(1000, 9999);

try {
    $connexion->beginTransaction();

    // 1. Enregistrement de la commande seulement après paiement confirmé.
      
    $utilisateurId = $_SESSION["utilisateur_id"] ?? null;

$requeteCommande = $connexion->prepare("
    INSERT INTO commandes_panier (
        utilisateur_id,
        nom_client,
        telephone,
        email,
        adresse_livraison,
        total,
        statut_paiement,
        methode_paiement
    ) VALUES (
        :utilisateur_id,
        :nom_client,
        :telephone,
        :email,
        :adresse_livraison,
        :total,
        'paye',
        :methode_paiement
    )
");

$requeteCommande->execute([
    ":utilisateur_id" => $utilisateurId,
    ":nom_client" => $client["nom_client"],
    ":telephone" => $client["telephone"],
    ":email" => $client["email"] !== "" ? $client["email"] : null,
    ":adresse_livraison" => $client["adresse_livraison"] !== "" ? $client["adresse_livraison"] : null,
    ":total" => $totalCommande,
    ":methode_paiement" => $methodePaiement
]);

    $commandeId = $connexion->lastInsertId();

    // 2. Enregistrement des articles de la commande.
    $requeteArticle = $connexion->prepare("
        INSERT INTO articles_commande (
            commande_id,
            nom_produit,
            prix,
            quantite,
            total_ligne
        ) VALUES (
            :commande_id,
            :nom_produit,
            :prix,
            :quantite,
            :total_ligne
        )
    ");

    foreach ($articles as $article) {
        $requeteArticle->execute([
            ":commande_id" => $commandeId,
            ":nom_produit" => $article["nom"],
            ":prix" => (int) $article["prix"],
            ":quantite" => (int) $article["quantite"],
            ":total_ligne" => (int) $article["total_ligne"]
        ]);
    }

    // 3. Enregistrement du paiement.
    $requetePaiement = $connexion->prepare("
        INSERT INTO paiements (
            commande_id,
            methode_paiement,
            telephone_paiement,
            reference_paiement,
            statut,
            message
        ) VALUES (
            :commande_id,
            :methode_paiement,
            :telephone_paiement,
            :reference_paiement,
            'paye',
            :message
        )
    ");

    $requetePaiement->execute([
        ":commande_id" => $commandeId,
        ":methode_paiement" => $methodePaiement,
        ":telephone_paiement" => $telephonePaiement !== "" ? $telephonePaiement : null,
        ":reference_paiement" => $referencePaiement,
        ":message" => $referenceClient !== "" ? $referenceClient : "Paiement simulé avec WAMP"
    ]);

    $connexion->commit();

    // La commande temporaire n'est plus utile.
    unset($_SESSION["commande_a_payer"]);

} catch (PDOException $erreur) {
    $connexion->rollBack();
    die("Erreur lors de l'enregistrement après paiement : " . $erreur->getMessage());
}

header("Location: retour_paiement.php?commande_id=" . $commandeId . "&reference=" . urlencode($referencePaiement));
exit;
?>
