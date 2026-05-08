<?php
// enregistrer_panier.php
// VERSION STRICTE : paiement avant enregistrement MySQL.
//
// Rôle de ce fichier :
// 1. Recevoir les données envoyées depuis panier.php.
// 2. Vérifier que le panier et les informations client sont valides.
// 3. Stocker temporairement la commande en session PHP.
// 4. Rediriger le client vers paiement.php.
//
// Important :
// Ce fichier n'insère rien dans MySQL.
// L'enregistrement dans MySQL se fera seulement dans traiter_paiement.php,
// après confirmation du paiement.


// Démarre la session PHP.
// La session permet de garder temporairement les informations du panier
// entre enregistrer_panier.php et paiement.php.
session_start();


// On vérifie que la page a bien été appelée avec la méthode POST.
// Si quelqu’un ouvre directement enregistrer_panier.php dans le navigateur,
// on le renvoie vers panier.php.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: panier.php");
    exit;
}


// Récupération des informations client envoyées par le formulaire du panier.
$nomClient = trim($_POST["nom_client"] ?? "");
$telephone = trim($_POST["telephone"] ?? "");
$email = trim($_POST["email"] ?? "");
$adresseLivraison = trim($_POST["adresse_livraison"] ?? "");


// Récupération du panier envoyé par JavaScript.
// Ce champ vient normalement d’un input hidden :
// <input type="hidden" name="articles_panier" id="articles-panier">
//
// Le contenu est au format JSON.
$articlesPanierJson = $_POST["articles_panier"] ?? "";


// Vérification des champs obligatoires.
// Ici, on oblige au minimum le nom et le téléphone.
if ($nomClient === "" || $telephone === "") {
    die("Erreur : le nom et le téléphone sont obligatoires.");
}


// Vérification de l’adresse email si elle est renseignée.
// Si l’email est vide, on l’accepte.
// S’il est rempli, il doit être valide.
if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Erreur : l'adresse email n'est pas valide.");
}


// Conversion du panier JSON en tableau PHP.
// Exemple JSON reçu :
// [
//   {"nom":"Chemise homme","prix":25000,"quantite":2,"image":"image.jpg"}
// ]
$articlesPanier = json_decode($articlesPanierJson, true);


// Vérification que le panier est bien un tableau
// et qu’il contient au moins un article.
if (!is_array($articlesPanier) || count($articlesPanier) === 0) {
    die("Erreur : le panier est vide ou invalide.");
}


// Cette variable contiendra le montant total de la commande.
$totalCommande = 0;


// Ce tableau contiendra les articles nettoyés et vérifiés.
// On évite de stocker directement les données brutes envoyées par le navigateur.
$articlesPropres = [];


// On parcourt chaque article du panier.
foreach ($articlesPanier as $article) {

    // Récupération et nettoyage des informations du produit.
    $nomProduit = trim($article["nom"] ?? "");
    $prix = (int) ($article["prix"] ?? 0);
    $quantite = (int) ($article["quantite"] ?? 0);
    $image = trim($article["image"] ?? "");


    // Vérification de sécurité basique.
    // Chaque article doit avoir :
    // - un nom
    // - un prix supérieur à 0
    // - une quantité supérieure à 0
    if ($nomProduit === "" || $prix <= 0 || $quantite <= 0) {
        die("Erreur : un article du panier est invalide.");
    }


    // Calcul du total pour cet article.
    $totalLigne = $prix * $quantite;


    // Ajout du total de l’article au total général de la commande.
    $totalCommande += $totalLigne;


    // On ajoute l’article nettoyé dans le tableau final.
    // Ce sont ces données propres qui seront gardées en session.
    $articlesPropres[] = [
        "nom" => $nomProduit,
        "prix" => $prix,
        "quantite" => $quantite,
        "image" => $image,
        "total_ligne" => $totalLigne
    ];
}


// On garde la commande temporairement en session.
//
// À ce stade :
// - rien n’est encore enregistré dans commandes_panier
// - rien n’est encore enregistré dans articles_commande
// - rien n’est encore enregistré dans paiements
//
// La commande est seulement préparée pour la page paiement.
$_SESSION["commande_a_payer"] = [
    "client" => [
        "nom_client" => $nomClient,
        "telephone" => $telephone,
        "email" => $email,
        "adresse_livraison" => $adresseLivraison
    ],
    "articles" => $articlesPropres,
    "total" => $totalCommande,

    // Date de création temporaire.
    // Utile si tu veux plus tard supprimer une commande temporaire trop ancienne.
    "cree_le" => time()
];


// Redirection vers la page paiement.
//
// paiement.php va lire $_SESSION["commande_a_payer"]
// pour afficher le total, les articles et les moyens de paiement.
header("Location: paiement.php");
exit;
?>