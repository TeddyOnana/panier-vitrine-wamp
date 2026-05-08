<?php
// retour_paiement.php
// Cette page s'affiche après le traitement du paiement.
//
// Rôle de cette page :
// 1. Récupérer l'ID de la commande et la référence du paiement depuis l'URL.
// 2. Vérifier que ce paiement existe bien dans la base de données.
// 3. Afficher un résumé du paiement au client.
// 4. Proposer un retour vers la boutique ou vers l'administration des paiements.

session_start();

$estAdmin = isset($_SESSION["utilisateur_id"]) && ($_SESSION["utilisateur_role"] ?? "") === "admin";

// Connexion à la base de données.
// Le fichier connexion.php doit créer une variable $connexion avec PDO.
require_once "connexion.php";


// Récupération de l'ID de la commande depuis l'URL.
// Exemple d'URL :
// retour_paiement.php?commande_id=1&reference=PAY-20260504-1234
$commandeId = (int) ($_GET["commande_id"] ?? 0);


// Récupération de la référence de paiement depuis l'URL.
$reference = trim($_GET["reference"] ?? "");


// Si l'ID de commande est invalide ou si la référence est vide,
// on arrête le script.
if ($commandeId <= 0 || $reference === "") {
    die("Paiement introuvable.");
}


// Requête pour récupérer les informations du paiement.
//
// On fait une jointure entre :
// - paiements : infos du paiement
// - commandes_panier : infos de la commande et du client
//
// On cherche uniquement le paiement qui correspond :
// - à la commande demandée
// - à la référence donnée dans l'URL
$requete = $connexion->prepare("
    SELECT 
        c.id AS commande_id,
        c.nom_client,
        c.total,
        c.statut_paiement,
        p.methode_paiement,
        p.telephone_paiement,
        p.reference_paiement,
        p.statut,
        p.date_paiement
    FROM paiements p
    INNER JOIN commandes_panier c ON c.id = p.commande_id
    WHERE p.commande_id = :commande_id
      AND p.reference_paiement = :reference
    LIMIT 1
");


// Exécution de la requête avec les valeurs reçues dans l'URL.
$requete->execute([
    ":commande_id" => $commandeId,
    ":reference" => $reference
]);


// Récupération du paiement.
$paiement = $requete->fetch(PDO::FETCH_ASSOC);


// Si aucun paiement correspondant n'est trouvé, on arrête le script.
if (!$paiement) {
    die("Paiement introuvable.");
}


// Fonction qui transforme le nom technique de la méthode de paiement
// en nom lisible pour l'utilisateur.
function nomMethode($methode) {
    return match ($methode) {
        "orange_money" => "Orange Money",
        "mtn_money" => "MTN Mobile Money",
        "carte_bancaire" => "Carte bancaire",
        "virement_bancaire" => "Virement bancaire",

        // Si aucune correspondance n'est trouvée, on affiche la valeur brute.
        default => $methode
    };
}


// Fonction qui formate un montant en FCFA.
// Exemple : 80000 devient "80 000 FCFA".
function prix($montant) {
    return number_format((int) $montant, 0, ',', ' ') . " FCFA";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">

    <!-- Titre affiché dans l'onglet du navigateur -->
    <title>Retour paiement - Maison Ted</title>

    <!-- Permet l'affichage responsive sur mobile -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Feuille de style de la page paiement -->
    <link rel="stylesheet" href="paiement.css">
</head>

<body>

<!-- Conteneur principal de la page retour paiement -->
<main class="conteneur-retour">

    <!-- Carte centrale affichant le résultat du paiement -->
    <section class="carte-retour">

        <!-- Petit titre décoratif -->
        <p class="petit-titre">Paiement enregistré</p>

        <!-- Titre principal -->
        <h1>Demande de paiement reçue</h1>

        <!-- Message indiquant la commande concernée -->
        <p>
            La commande 
            <strong>#<?= htmlspecialchars($paiement["commande_id"]) ?></strong> 
            de 
            <strong><?= htmlspecialchars($paiement["nom_client"]) ?></strong> 
            est enregistrée.
        </p>

        <!-- Statut du paiement : paye, en_attente, etc. -->
        <div class="badge-statut">
            <?= htmlspecialchars($paiement["statut"]) ?>
        </div>


        <!-- Détails du paiement -->
        <div class="details-retour">

            <!-- Méthode de paiement utilisée -->
            <p>
                <strong>Méthode :</strong> 
                <?= htmlspecialchars(nomMethode($paiement["methode_paiement"])) ?>
            </p>

            <!-- Référence unique du paiement -->
            <p>
                <strong>Référence :</strong> 
                <?= htmlspecialchars($paiement["reference_paiement"]) ?>
            </p>

            <!-- Montant total payé ou à payer -->
            <p>
                <strong>Total :</strong> 
                <?= prix($paiement["total"]) ?>
            </p>

            <!-- Numéro de paiement affiché seulement s'il existe -->
            <?php if (!empty($paiement["telephone_paiement"])): ?>
                <p>
                    <strong>Numéro paiement :</strong> 
                    <?= htmlspecialchars($paiement["telephone_paiement"]) ?>
                </p>
            <?php endif; ?>
        </div>


        <!-- Message important pour rappeler que WAMP ne fait pas de vrai paiement -->
        <div class="alerte avertissement">
            En local avec WAMP, aucun vrai paiement n’a été débité. 
            Cette page sert à tester le flux.
        </div>


        <!-- Actions proposées après le paiement -->
        <div class="actions-retour">

            <!-- Retour vers la boutique -->
            <a href="index.php" class="bouton-secondaire">
                Retour boutique
            </a>

            <?php if ($estAdmin): ?>
                <!-- Lien vers la page admin des paiements -->
                <a href="admin_paiements.php" class="bouton-payer">
                    Voir paiements
                </a>
            <?php endif; ?>
        </div>
    </section>
</main>

<!-- 
    On vide le panier local du navigateur après le paiement.
    Cela évite que l'utilisateur revienne avec les mêmes articles encore présents.
-->
<script>
    localStorage.removeItem("panierMaisonTed");
</script>

</body>
</html>