<?php
session_start();

if (!isset($_SESSION["commande_a_payer"])) {
    header("Location: panier.php");
    exit;
}

if (!isset($_SESSION["utilisateur_id"])) {
    $_SESSION["retour_apres_connexion"] = "paiement.php";
    header("Location: connexion_utilisateur.php");
    exit;
}

$commandeTemporaire = $_SESSION["commande_a_payer"];
$client = $commandeTemporaire["client"];
$articles = $commandeTemporaire["articles"];
$total = (int) $commandeTemporaire["total"];

function afficherPrix($montant) {
    return number_format((int) $montant, 0, ',', ' ') . " FCFA";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">

    <!-- Titre affiché dans l'onglet du navigateur -->
    <title>Paiement - Maison Ted</title>

    <!-- Permet l'affichage responsive sur mobile -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Bibliothèque d'icônes Boxicons -->
    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css">

    <!-- Feuille de style de la page paiement -->
    <link rel="stylesheet" href="paiement.css">
</head>

<body>

    <!-- En-tête de la page paiement -->
    <header class="entete-paiement">

        <!-- Lien vers la page d'accueil de la boutique -->
        <a href="index.php" class="logo-paiement">Maison Ted</a>

        <!-- Lien pour revenir au panier si le client veut modifier sa commande -->
        <a href="panier.php" class="lien-retour">Retour au panier</a>
    </header>


    <!-- Contenu principal de la page paiement -->
    <main class="conteneur-paiement">

        <!-- Partie gauche : formulaire de paiement -->
        <section class="carte-paiement">

            <!-- Petit titre visuel -->
            <p class="petit-titre">Paiement obligatoire</p>

            <!-- Titre principal -->
            <h1>Payez avant l’enregistrement de la commande</h1>

            <!-- Informations du client récupérées depuis la session -->
            <p>
                Client : <strong><?= htmlspecialchars($client["nom_client"]) ?></strong><br>
                Téléphone : <strong><?= htmlspecialchars($client["telephone"]) ?></strong>
            </p>


            <!-- Bloc qui affiche le total à payer -->
            <div class="bloc-total">
                <span>Total à payer</span>
                <strong><?= afficherPrix($total) ?></strong>
            </div>


            <!-- Message d'avertissement pour expliquer que le paiement est simulé avec WAMP -->
            <div class="alerte avertissement">
                Version WAMP : le paiement est simulé. En vrai site, cette page doit appeler une API Orange Money,
                MTN Mobile Money, CinetPay, Flutterwave ou une banque.
            </div>


            <!-- 
                Formulaire de paiement.
                Quand le client clique sur le bouton de confirmation,
                les données sont envoyées vers traiter_paiement.php.

                traiter_paiement.php devra :
                - vérifier le moyen de paiement choisi ;
                - confirmer ou simuler le paiement ;
                - enregistrer la commande dans MySQL si le paiement est confirmé.
            -->
            <form action="traiter_paiement.php" method="POST" class="formulaire-paiement" id="formulaire-paiement">

                <!-- Grille des méthodes de paiement disponibles -->
                <div class="grille-methodes">

                    <!-- Méthode Orange Money -->
                    <label class="carte-methode">
                        <input type="radio" name="methode_paiement" value="orange_money" required>
                        <span class="icone-methode orange">
                            <i class='bx bx-mobile-alt'></i>
                        </span>
                        <strong>Orange Money</strong>
                        <small>Paiement mobile money</small>
                    </label>


                    <!-- Méthode MTN Mobile Money -->
                    <label class="carte-methode">
                        <input type="radio" name="methode_paiement" value="mtn_money" required>
                        <span class="icone-methode mtn">
                            <i class='bx bx-mobile'></i>
                        </span>
                        <strong>MTN Mobile Money</strong>
                        <small>Paiement mobile money</small>
                    </label>


                    <!-- Méthode carte bancaire -->
                    <label class="carte-methode">
                        <input type="radio" name="methode_paiement" value="carte_bancaire" required>
                        <span class="icone-methode carte">
                            <i class='bx bx-credit-card'></i>
                        </span>
                        <strong>Carte bancaire</strong>
                        <small>Passerelle bancaire</small>
                    </label>


                    <!-- Méthode virement bancaire -->
                    <label class="carte-methode">
                        <input type="radio" name="methode_paiement" value="virement_bancaire" required>
                        <span class="icone-methode banque">
                            <i class='bx bxs-bank'></i>
                        </span>
                        <strong>Virement bancaire</strong>
                        <small>Validation manuelle</small>
                    </label>
                </div>


                <!-- 
                    Champ téléphone utilisé surtout pour Orange Money et MTN Mobile Money.
                    Par défaut, il est prérempli avec le téléphone du client.
                -->
                <div class="groupe-champ" id="zone-telephone-paiement">
                    <label for="telephone_paiement">Numéro de paiement</label>

                    <input
                        type="tel"
                        id="telephone_paiement"
                        name="telephone_paiement"
                        value="<?= htmlspecialchars($client["telephone"]) ?>"
                        placeholder="Exemple : 695632493">
                </div>


                <!-- 
                    Champ libre pour une référence ou un commentaire.
                    Exemple : nom du payeur, référence de transaction, remarque, etc.
                -->
                <div class="groupe-champ">
                    <label for="reference_client">Référence ou message</label>

                    <textarea
                        id="reference_client"
                        name="reference_client"
                        rows="3"
                        placeholder="Exemple : nom du payeur, référence de transaction, remarque..."></textarea>
                </div>


                <!-- 
                    Bouton final.
                    En WAMP, ce bouton simule le paiement.
                    Sur un vrai site, il doit lancer le traitement API dans traiter_paiement.php.
                -->
                <button type="submit" class="bouton-payer">
                    Confirmer le paiement et enregistrer la commande
                </button>
            </form>
        </section>


        <!-- Partie droite : résumé du panier -->
        <aside class="resume-commande">

            <h2>Résumé du panier</h2>

            <!-- Liste des articles du panier -->
            <div class="liste-articles">

                <!-- Boucle sur chaque article de la commande temporaire -->
                <?php foreach ($articles as $article): ?>

                    <div class="ligne-article">
                        <div>
                            <!-- Nom du produit -->
                            <strong><?= htmlspecialchars($article["nom"]) ?></strong>

                            <!-- Quantité × prix unitaire -->
                            <span>
                                <?= htmlspecialchars($article["quantite"]) ?> ×
                                <?= afficherPrix($article["prix"]) ?>
                            </span>
                        </div>

                        <!-- Total de la ligne produit -->
                        <b><?= afficherPrix($article["total_ligne"]) ?></b>
                    </div>

                <?php endforeach; ?>
            </div>


            <!-- Total général du panier -->
            <div class="ligne-total">
                <span>Total</span>
                <strong><?= afficherPrix($total) ?></strong>
            </div>
        </aside>
    </main>


    <!-- Script JS qui vérifie que l'utilisateur a choisi un moyen de paiement -->
    <script src="paiement.js"></script>
</body>
</html>