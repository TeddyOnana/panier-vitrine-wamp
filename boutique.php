<?php
// boutique.php
// Page boutique complète.
// Elle affiche tous les produits disponibles enregistrés dans la table produits.

// On démarre la session pour gérer l'affichage connexion/déconnexion.
session_start();

// Connexion à la base de données.
require_once "connexion.php";

// Récupération de tous les produits disponibles.
// On affiche uniquement les produits avec statut = disponible.
// La boutique affiche tous les produits disponibles.
// On ne filtre pas avec est_tendance ici.
$requeteProduits = $connexion->query("
    SELECT 
        id,
        nom,
        description,
        prix,
        categorie,
        image,
        stock,
        statut,
        est_tendance
    FROM produits
    WHERE statut = 'disponible'
    ORDER BY date_creation DESC
");

// Transformation du résultat en tableau PHP.
$produits = $requeteProduits->fetchAll(PDO::FETCH_ASSOC);

// Fonction pour afficher les prix en FCFA.
function afficherPrix($montant) {
    return number_format((int) $montant, 0, ',', ' ') . " FCFA";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Boutique - Maison Ted</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Icônes Boxicons -->
    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css">

    <!-- Ton fichier CSS principal -->
    <link rel="stylesheet" href="style.css">
</head>

<body>

<!-- Header de la boutique -->
<header class="entete-site">

    <a href="index.php" class="logo">
        Maison Ted
    </a>

    <nav class="menu-navigation" id="menu-navigation">
        <a href="index.php">Accueil</a>
        <a href="boutique.php">Boutique</a>
        <?php if (!isset($_SESSION["utilisateur_role"]) || $_SESSION["utilisateur_role"] !== "admin"): ?>
            <a href="panier.php">Panier</a>
        <?php endif; ?>
        <?php if (isset($_SESSION["utilisateur_id"]) && ($_SESSION["utilisateur_role"] ?? "") === "admin"): ?>
            <a href="crud_produits.php">Gestion produits</a>
        <?php endif; ?>

        <?php if (isset($_SESSION["utilisateur_id"])): ?>

            <!-- Affiché seulement si l'utilisateur est connecté -->
            <span class="nom-utilisateur">
                Bonjour <?= htmlspecialchars($_SESSION["utilisateur_nom"]) ?>
            </span>

            <a href="deconnexion.php">Déconnexion</a>

        <?php else: ?>

            <!-- Affiché seulement si l'utilisateur n'est pas connecté -->
            <a href="inscription.php">Inscription</a>
            <a href="connexion_utilisateur.php">Connexion</a>

        <?php endif; ?>
    </nav>
</header>


<main>

    <!-- Titre de la page boutique -->
    <section class="section-boutique">
        <div class="section-heading">
            <p class="eyebrow">Boutique</p>
            <h1>Tous nos produits</h1>
            <p>
                Les produits affichés ici viennent directement de la base de données.
                Quand tu ajoutes un produit dans le CRUD, il apparaît ici automatiquement.
            </p>
        </div>

        <?php if (count($produits) === 0): ?>

            <!-- Message affiché si aucun produit n'existe -->
            <p class="message-vide">
                Aucun produit disponible pour le moment.
            </p>

        <?php else: ?>

            <!-- Grille complète des produits -->
            <div class="grille-produits">

                <?php foreach ($produits as $produit): ?>

                    <!-- Carte produit générée depuis MySQL -->
                    <article 
                        class="carte-produit"
                        data-categorie="<?= htmlspecialchars($produit["categorie"]) ?>"
                        data-nom="<?= htmlspecialchars(strtolower($produit["nom"])) ?>"
                    >

                        <!-- Image du produit -->
                        <div class="image-produit">

                            <?php if (!empty($produit["image"])): ?>

                                <img 
                                    src="<?= htmlspecialchars($produit["image"]) ?>" 
                                    alt="<?= htmlspecialchars($produit["nom"]) ?>"
                                >

                            <?php else: ?>

                                <span>Photo produit</span>

                            <?php endif; ?>

                            <span class="badge">
                                <?= htmlspecialchars($produit["categorie"]) ?>
                            </span>
                        </div>

                        <!-- Informations du produit -->
                        <div class="infos-produit">

                            <h3>
                                <?= htmlspecialchars($produit["nom"]) ?>
                            </h3>

                            <p class="prix">
                                <?= afficherPrix($produit["prix"]) ?>
                            </p>

                            <p class="description">
                                <?= htmlspecialchars($produit["description"] ?? "Produit disponible.") ?>
                            </p>

                            <p class="stock-produit">
                                Stock : <?= htmlspecialchars($produit["stock"]) ?>
                            </p>

                            <!-- Bouton d'ajout au panier -->
                            <button
                                type="button"
                                class="bouton-ajouter-panier"
                                data-id="<?= htmlspecialchars($produit["id"]) ?>"
                                data-nom="<?= htmlspecialchars($produit["nom"]) ?>"
                                data-prix="<?= htmlspecialchars($produit["prix"]) ?>"
                                data-image="<?= htmlspecialchars($produit["image"] ?? "") ?>"
                            >
                                Ajouter au panier
                            </button>
                        </div>
                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>
    </section>

</main>

<!-- Script panier : permet au bouton Ajouter au panier de fonctionner -->
<script src="panier.js"></script>

</body>
</html>