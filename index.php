<?php
// index.php
// Page d'accueil de Maison Ted.
//
// Rôle de cette page :
// 1. Afficher la page vitrine.
// 2. Afficher les produits tendances depuis la table MySQL "produits".
// 3. Afficher Connexion / Inscription si l'utilisateur n'est pas connecté.
// 4. Afficher Bonjour + Déconnexion si l'utilisateur est connecté.
// 5. Permettre l'ajout des produits au panier avec panier.js.


// On démarre la session PHP.
// Elle permet de savoir si un utilisateur est connecté ou non.
session_start();


// Connexion à la base de données.
// Le fichier connexion.php doit contenir la variable $connexion avec PDO.
require_once "connexion.php";


// Récupération des produits tendances depuis MySQL.
// On affiche uniquement les produits disponibles.
// LIMIT 4 signifie : afficher seulement 4 produits sur la page d'accueil.
// est_tendance = 1 indique que le produit doit être mis en avant.
$requeteTendances = $connexion->query(" 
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
      AND est_tendance = 1
    ORDER BY date_creation DESC
    LIMIT 4
");


// Transformation du résultat SQL en tableau associatif PHP.
// Cela permet de boucler facilement sur les produits dans le HTML.
$produitsTendances = $requeteTendances->fetchAll(PDO::FETCH_ASSOC);


// Fonction qui formate les prix en FCFA.
// Exemple : 80000 devient "80 000 FCFA".
function afficherPrix($montant) {
    return number_format((int) $montant, 0, ',', ' ') . " FCFA";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />

    <!-- Permet au site de s'adapter aux téléphones et tablettes -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <!-- Description du site pour les moteurs de recherche !-->
    <meta 
        name="description" 
        content="Boutique vitrine de vêtements : collections homme, femme et accessoires avec panier, paiement et gestion des produits." 
    />

    <title>Maison Ted — Vêtements & Style</title>

    <!-- Feuille de style principale -->
    <link rel="stylesheet" href="style.css" />

    <!-- Préconnexion pour charger plus vite les icônes Boxicons -->
    <link rel="preconnect" href="https://unpkg.com" />

    <!-- Bibliothèque d'icônes Boxicons -->
    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" />
</head>

<body>

    <!-- En-tête fixe : logo, menu, panier, connexion et bouton mobile -->
    <header class="entete-site" id="haut">

        <!-- Logo de la boutique -->
        <a class="logo" href="index.php" aria-label="Retour à l'accueil">
            <img src="ted.jpg" alt="Logo Maison Ted" />
            <span>Maison Ted</span>

            <!-- Texte de secours si le logo ne s'affiche pas -->
            <span class="logo-remplacement">MT</span>
        </a>


        <!-- Menu principal -->
        <nav class="menu-navigation" id="menu-navigation" aria-label="Navigation principale">

            <!-- Liens vers les sections de la page d'accueil -->
            <a href="index.php">Accueil</a>
            <?php if (!isset($_SESSION["utilisateur_role"]) || $_SESSION["utilisateur_role"] !== "admin"): ?>
                <a href="#collections">Collections</a>
            <?php endif; ?>

            <!-- Page boutique complète : affiche tous les produits depuis MySQL -->
            <a href="boutique.php">Boutique</a>

            <!-- Section des produits tendances sur la page d'accueil -->
            <a href="#produits">Tendances</a>

            <?php if (!isset($_SESSION["utilisateur_role"]) || $_SESSION["utilisateur_role"] !== "admin"): ?>
                <a href="#apropos">À propos</a>
                <a href="#contact">Contact</a>
            <?php endif; ?>

            <!-- Lien vers le CRUD produits réservé aux administrateurs -->
            <?php if (isset($_SESSION["utilisateur_id"]) && ($_SESSION["utilisateur_role"] ?? "") === "admin"): ?>
                <a href="crud_produits.php">Gestion produits</a>
            <?php endif; ?>

            <!-- Lien vers le panier : visible uniquement pour les clients et utilisateurs non-admin -->
            <?php if (!isset($_SESSION["utilisateur_role"]) || $_SESSION["utilisateur_role"] !== "admin"): ?>
                <a href="panier.php">Panier</a>
            <?php endif; ?>

            <!-- Affichage différent selon l'état de connexion -->
            <?php if (isset($_SESSION["utilisateur_id"])): ?>

                <!-- Si l'utilisateur est connecté, on affiche son nom et la déconnexion -->
                <span class="nom-utilisateur">
                    Bonjour <?= htmlspecialchars($_SESSION["utilisateur_nom"]) ?>
                </span>

                <a href="deconnexion.php">Déconnexion</a>

            <?php else: ?>

                <!-- Si l'utilisateur n'est pas connecté, on affiche inscription et connexion -->
                <a href="inscription.php">Inscription</a>
                <a href="connexion_utilisateur.php">Connexion</a>

            <?php endif; ?>
        </nav>


        <?php if (!isset($_SESSION["utilisateur_role"]) || $_SESSION["utilisateur_role"] !== "admin"): ?>
            <!-- Lien vers le panier.
                 Le compteur est mis à jour automatiquement par panier.js. -->
            <a href="panier.php" class="lien-panier">
                <i class='bx bx-cart'></i>
                Panier
                <span id="compteur-panier">0</span>
            </a>
        <?php endif; ?>


        <!-- Actions rapides : WhatsApp + bouton menu mobile -->
        <div class="actions-entete">


            <!-- Bouton hamburger pour mobile -->
            <button 
                class="bouton-icone" 
                id="bouton-menu" 
                type="button" 
                aria-label="Ouvrir le menu" 
                aria-expanded="false"
            >
                <i class='bx bx-menu'></i>
            </button>
        </div>
    </header>


    <main>

        <!-- Section d'accueil : grande introduction de la boutique -->
        <section class="section-accueil">

            <!-- Superposition visuelle sur l'image de fond -->
            <div class="superposition-accueil"></div>

            <!-- Texte principal de l'accueil -->
            <div class="contenu-accueil">
                <p class="surtitre">Nouvelle saison</p>

                <h1>Des habits élégants pour sortir du lot.</h1>

                <p class="texte-accueil">
                    Découvrez une sélection de vêtements homme, femme et accessoires.
                    Ajoutez vos articles au panier, passez au paiement et finalisez votre commande.
                </p>

                <div class="boutons-accueil">

                    <!-- Bouton vers la section tendances -->
                    <a class="bouton-principal" href="#produits">
                        Voir les produits 
                        <i class='bx bx-right-arrow-alt'></i>
                    </a>

                    <!-- Bouton vers la boutique complète -->
                    <a class="bouton-secondaire" href="boutique.php">
                        Voir toute la boutique
                    </a>
                </div>
            </div>
        </section>


        <!-- Section collections : familles principales de produits -->
        <section class="section-collections" id="collections">

            <div class="entete-section">
                <p class="surtitre">Notre univers</p>
                <h2>Collections disponibles</h2>
            </div>

            <div class="grille-collections">

                <!-- Collection femme -->
                <article class="carte-collection">
                    <i class='bx bx-male-female'></i>
                    <h3>Mode Femme</h3>
                    <p>Robes, ensembles, chemisiers et looks de sortie.</p>
                </article>

                <!-- Collection homme -->
                <article class="carte-collection">
                    <i class='bx bx-user'></i>
                    <h3>Mode Homme</h3>
                    <p>Ensembles, chemises, pantalons et pièces habillées.</p>
                </article>

                <!-- Collection accessoires -->
                <article class="carte-collection">
                    <i class='bx bx-shopping-bag'></i>
                    <h3>Accessoires</h3>
                    <p>Sacs, bijoux, lunettes et détails pour compléter votre tenue.</p>
                </article>
            </div>
        </section>


        <!-- Section produits tendances : affichage dynamique depuis MySQL -->
        <section class="section-produits" id="produits">

            <div class="entete-section avec-actions">
                <div>
                    <p class="surtitre">Catalogue</p>
                    <h2>Nos sélections tendance</h2>
                </div>

                <!-- Outils de filtrage utilisés par script.js -->
                <div class="outils-produits">

                    <!-- Label caché ou visible selon ton CSS, utile pour l'accessibilité -->
                    <label class="label-recherche" for="recherche-produit">
                        Recherche produit
                    </label>

                    <!-- Barre de recherche -->
                    <input 
                        id="recherche-produit" 
                        type="search" 
                        placeholder="Rechercher un habit..." 
                    />

                    <!-- Filtre par catégorie -->
                    <select id="filtre-categorie" aria-label="Filtrer par catégorie">
                        <option value="toutes">Toutes les catégories</option>
                        <option value="femme">Femme</option>
                        <option value="homme">Homme</option>
                        <option value="accessoires">Accessoires</option>
                        <option value="enfant">Enfant</option>
                    </select>
                </div>
            </div>


            <?php if (count($produitsTendances) === 0): ?>

                <!-- Message affiché si aucun produit disponible n'existe en base -->
                <p class="message-vide" style="display: block;">
                    Aucun produit disponible pour le moment. 
                    Ajoutez des produits depuis la page Gestion produits.
                </p>

            <?php else: ?>

                <!-- Grille des produits venant de la base de données -->
                <div class="grille-produits" id="grille-produits">

                    <!-- Boucle PHP : un article HTML est créé pour chaque produit MySQL -->
                    <?php foreach ($produitsTendances as $produit): ?>

                        <!-- Carte produit générée automatiquement depuis MySQL.
                             data-categorie et data-nom servent au filtre JavaScript. -->
                        <article 
                            class="carte-produit"
                            data-categorie="<?= htmlspecialchars($produit["categorie"]) ?>"
                            data-nom="<?= htmlspecialchars(strtolower($produit["nom"])) ?>"
                        >

                            <!-- Zone image du produit --> 
                            <div class="image-produit <?= empty($produit["image"]) ? 'image-temporaire' : '' ?>">

                                <?php if (!empty($produit["image"])): ?>

                                    <!-- Image du produit si elle existe dans la base -->
                                    <img 
                                        src="<?= htmlspecialchars($produit["image"]) ?>" 
                                        alt="<?= htmlspecialchars($produit["nom"]) ?>"
                                    >

                                <?php else: ?>

                                    <!-- Texte affiché si aucune image n'est renseignée -->
                                    <span>Photo produit</span>

                                <?php endif; ?>

                                <!-- Petite étiquette sur l'image -->
                                <span class="etiquette">
                                    <?= htmlspecialchars($produit["categorie"]) ?>
                                </span>
                            </div>


                            <!-- Informations du produit -->
                            <div class="infos-produit">

                                <!-- Nom du produit -->
                                <h3>
                                    <?= htmlspecialchars($produit["nom"]) ?>
                                </h3>

                                <!-- Prix formaté -->
                                <p class="prix">
                                    <?= afficherPrix($produit["prix"]) ?>
                                </p>

                                <!-- Description du produit -->
                                <p class="description">
                                    <?= htmlspecialchars($produit["description"] ?? "Produit disponible en boutique.") ?>
                                </p>

                                <!-- Stock du produit -->
                                <p class="stock-produit">
                                    Stock : <?= htmlspecialchars($produit["stock"]) ?>
                                </p>

                                <!-- 
                                    Bouton d'ajout au panier.
                                    panier.js lit les attributs data-nom, data-prix et data-image.
                                    Attention : pour un vrai site sécurisé, il faudra plutôt envoyer data-id
                                    et récupérer le vrai prix côté serveur.
                                -->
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


                <!-- Message utilisé par script.js si la recherche ne trouve aucun produit -->
                <p class="message-vide" id="message-vide">
                    Aucun produit ne correspond à votre recherche.
                </p>


                <!-- Bouton vers la boutique complète -->
                <div class="zone-bouton-boutique">
                    <a href="boutique.php" class="bouton-secondaire">
                        Voir toute la boutique
                    </a>
                </div>

            <?php endif; ?>
        </section>


        <!-- Section à propos : explication de la boutique -->
        <section class="section-apropos" id="apropos">

            <div class="contenu-apropos">
                <p class="surtitre">À propos</p>

                <h2>Une vitrine simple, claire et orientée commande.</h2>

                <p>
                    Maison Ted présente des habits et accessoires avec un parcours simple :
                    choix du produit, ajout au panier, paiement simulé et enregistrement de la commande.
                </p>

                <div class="points-apropos">
                    <span>
                        <i class='bx bx-check'></i> Catalogue dynamique
                    </span>

                    <span>
                        <i class='bx bx-check'></i> Panier fonctionnel
                    </span>

                    <span>
                        <i class='bx bx-check'></i> Paiement avant enregistrement
                    </span>
                </div>
            </div>
        </section>


        <!-- Section contact : coordonnées principales de la boutique -->
        <section class="section-contact" id="contact">

            <div class="entete-section">
                <p class="surtitre">Contact</p>
                <h2>Contactez-nous</h2>
            </div>

            <div class="grille-contact">

                <!-- Adresse -->
                <div class="carte-contact">
                    <i class='bx bx-map'></i>
                    <h3>Adresse</h3>
                    <p>Akwa, Douala — Cameroun</p>
                </div>

                <!-- WhatsApp -->
                <div class="carte-contact">
                    <i class='bx bxl-whatsapp'></i>
                    <h3>WhatsApp</h3>
                    <p>
                        <a 
                            href="https://wa.me/237695632493" 
                            target="_blank" 
                            rel="noopener"
                        >
                            +237 695 632 493
                        </a>
                    </p>
                </div>

                <!-- Email -->
                <div class="carte-contact">
                    <i class='bx bx-envelope'></i>
                    <h3>Email</h3>
                    <p>
                        <a href="mailto:contact@maisonted.com">
                            contact@maisonted.com
                        </a>
                    </p>
                </div>
            </div>
        </section>
    </main>


    <!-- Pied de page : copyright et réseaux sociaux -->
    <footer class="pied-page">

        <p>© 2026 Maison Ted. Tous droits réservés.</p>

        <div class="liens-sociaux" aria-label="Réseaux sociaux">
            <a href="#" aria-label="Facebook">
                <i class='bx bxl-facebook'></i>
            </a>

            <a href="#" aria-label="Instagram">
                <i class='bx bxl-instagram'></i>
            </a>

            <a href="#" aria-label="TikTok">
                <i class='bx bxl-tiktok'></i>
            </a>
        </div>
    </footer>


    <!-- Scripts JS : chargés en fin de page pour accélérer le rendu -->
    <!-- script.js gère le menu mobile et les filtres produit de la page d'accueil -->
    <script src="script.js"></script>

    <!-- panier.js gère l'ajout au panier depuis les produits et met à jour le compteur -->
    <script src="panier.js"></script>
</body>
</html>