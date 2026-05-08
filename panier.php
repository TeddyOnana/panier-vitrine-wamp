<?php
session_start();

if (isset($_SESSION["utilisateur_role"]) && $_SESSION["utilisateur_role"] === "admin") {
    header("Location: crud_produits.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Panier - Maison Ted</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Icônes utilisées dans le panier -->
    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css">

    <!-- Style de la page panier -->
    <link rel="stylesheet" href="panier.css">
</head>
<body>

    <!-- En-tête simple du panier -->
    <header class="entete-panier">
        <a href="index.php" class="logo-panier">Maison Ted</a>

        <nav class="navigation-panier">
            <a href="index.php">Accueil</a>
            <a href="boutique.php">Produits</a>
            <a href="panier.php" class="lien-actif">
                <i class='bx bx-cart'></i>
                Panier
                <span id="compteur-panier">0</span>
            </a>
        </nav>
    </header>

    <main class="conteneur-panier">
        <!-- Liste des articles ajoutés au panier -->
        <section class="zone-panier">
            <div class="titre-page">
                <p class="petit-titre">Votre sélection</p>
                <h1>Panier</h1>
                <p>Vérifiez les articles avant d’enregistrer la commande.</p>
            </div>

            <p class="message-panier-vide" id="message-panier-vide">
                Votre panier est vide.
            </p>

            <div class="liste-articles-panier" id="liste-articles-panier"></div>
        </section>

        <!-- Résumé de commande + formulaire client -->
        <aside class="resume-commande">
            <h2>Résumé de commande</h2>

            <div class="ligne-resume">
                <span>Total articles</span>
                <strong id="nombre-articles">0</strong>
            </div>

            <div class="ligne-resume total">
                <span>Total</span>
                <strong id="total-panier">0 FCFA</strong>
            </div>

            <!-- Formulaire envoyé à PHP pour enregistrer dans MySQL -->
             
            <form action="enregistrer_panier.php" method="POST" class="formulaire-client" id="formulaire-client">
                
                <!-- Champ caché rempli par JavaScript avec le contenu du panier -->
                <input type="hidden" name="articles_panier" id="articles-panier">
                

                <div class="groupe-champ">
                    <label for="nom_client">Nom complet <span>*</span></label>
                    <input type="text" id="nom_client" name="nom_client" required>
                </div>

                <div class="groupe-champ">
                    <label for="telephone">Téléphone / WhatsApp <span>*</span></label>
                    <input type="tel" id="telephone" name="telephone" required>
                </div>

                <div class="groupe-champ">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email">
                </div>

                <div class="groupe-champ">
                    <label for="adresse_livraison">Adresse de livraison</label>
                    <textarea id="adresse_livraison" name="adresse_livraison" rows="3"></textarea>
                </div>

                <button type="submit" class="bouton-valider" id="bouton-valider">
                    Enregistrer la commande
                </button>
            </form>

            <button type="button" class="bouton-vider" id="bouton-vider-panier">
                Vider le panier
            </button>
        </aside>
    </main>

    <!-- Script du panier -->
    <script src="panier.js"></script>
</body>
</html>
