<?php
// admin_paiements.php
// Cette page affiche la liste des paiements enregistrés dans la base de données.
// Elle permet aussi, en local, de marquer manuellement un paiement comme payé.

session_start();

// Protection admin : accès réservé aux administrateurs.
if (!isset($_SESSION["utilisateur_id"])) {
    $_SESSION["retour_apres_connexion"] = "admin_paiements.php";
    header("Location: connexion_utilisateur.php");
    exit;
}

if (($_SESSION["utilisateur_role"] ?? "") !== "admin") {
    header("Location: index.php");
    exit;
}

// On inclut le fichier de connexion à la base de données.
// Ce fichier doit créer la variable $connexion avec PDO.
require_once "connexion.php";

// Requête SQL pour récupérer tous les paiements.
// On fait une jointure entre :
// - la table paiements : informations liées au paiement
// - la table commandes_panier : informations liées à la commande et au client
$requete = $connexion->query("
    SELECT 
        p.id,
        p.commande_id,
        c.nom_client,
        c.total,
        p.methode_paiement,
        p.telephone_paiement,
        p.reference_paiement,
        p.statut,
        p.date_paiement
    FROM paiements p
    INNER JOIN commandes_panier c ON c.id = p.commande_id
    ORDER BY p.date_paiement DESC
");

// On récupère tous les résultats sous forme de tableau associatif.
// Exemple : $paiements[0]["nom_client"]
$paiements = $requete->fetchAll(PDO::FETCH_ASSOC);

// Fonction qui formate un montant en FCFA.
// Exemple : 80000 devient "80 000 FCFA".
function prix($montant) {
    return number_format((int) $montant, 0, ',', ' ') . " FCFA";
}

// Fonction qui transforme le nom technique de la méthode de paiement
// en nom lisible pour l’utilisateur.
function nomMethode($methode) {
    return match ($methode) {
        "orange_money" => "Orange Money",
        "mtn_money" => "MTN Mobile Money",
        "carte_bancaire" => "Carte bancaire",
        "virement_bancaire" => "Virement bancaire",

        // Si la méthode n’est pas reconnue, on affiche sa valeur brute.
        default => $methode
    };
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">

    <!-- Titre affiché dans l’onglet du navigateur -->
    <title>Admin paiements - Maison Ted</title>

    <!-- Permet un affichage responsive sur mobile -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Feuille de style de la page paiement/admin -->
    <link rel="stylesheet" href="paiement.css">
    <style>
        .liens-admin {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
            justify-content: flex-end;
        }

        .liens-admin a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 18px;
            border-radius: 999px;
            border: 1px solid #ece3df;
            background: #ffffff;
            color: #141414;
            font-weight: 700;
            transition: background 0.2s ease;
        }

        .liens-admin a:hover {
            background: #f7f0ef;
        }
    </style>
</head>

<body>

<!-- Conteneur principal de la page admin -->
<main class="conteneur-admin">

    <!-- En-tête de la page admin -->
    <header class="entete-admin">
        <div>
            <p class="petit-titre">Administration</p>
            <h1>Paiements</h1>

            <!-- Affiche le nombre total de paiements trouvés -->
            <p>Total : <?= count($paiements) ?> paiement(s)</p>
        </div>

        <!-- Navigation administrative interne -->
        <nav class="liens-admin">
            <a href="crud_produits.php">Produits</a>
            <a href="admin_paiements.php">Paiements</a>
            <a href="liste_commandes_panier.php">Commandes</a>
            <a href="deconnexion.php">Déconnexion</a>
        </nav>
    </header>

    <!-- Si aucun paiement n’existe dans la base, on affiche un message -->
    <?php if (count($paiements) === 0): ?>

        <p class="alerte info">Aucun paiement enregistré.</p>

    <?php else: ?>

        <!-- Conteneur responsive pour éviter que le tableau dépasse sur mobile -->
        <div class="table-responsive">

            <!-- Tableau des paiements -->
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Commande</th>
                        <th>Client</th>
                        <th>Méthode</th>
                        <th>Téléphone</th>
                        <th>Référence</th>
                        <th>Total</th>
                        <th>Statut</th>
                        <th>Date</th>
                        <th>Action locale</th>
                    </tr>
                </thead>

                <tbody>
                    <!-- Boucle sur chaque paiement récupéré en base de données -->
                    <?php foreach ($paiements as $paiement): ?>

                        <tr>
                            <!-- ID du paiement -->
                            <td>
                                <?= htmlspecialchars($paiement["id"]) ?>
                            </td>

                            <!-- Numéro de commande liée au paiement -->
                            <td>
                                #<?= htmlspecialchars($paiement["commande_id"]) ?>
                            </td>

                            <!-- Nom du client -->
                            <td>
                                <?= htmlspecialchars($paiement["nom_client"]) ?>
                            </td>

                            <!-- Méthode de paiement formatée -->
                            <td>
                                <?= htmlspecialchars(nomMethode($paiement["methode_paiement"])) ?>
                            </td>

                            <!-- Numéro utilisé pour le paiement, s’il existe -->
                            <td>
                                <?= htmlspecialchars($paiement["telephone_paiement"] ?? "") ?>
                            </td>

                            <!-- Référence unique du paiement -->
                            <td>
                                <?= htmlspecialchars($paiement["reference_paiement"]) ?>
                            </td>

                            <!-- Montant total de la commande -->
                            <td>
                                <?= prix($paiement["total"]) ?>
                            </td>

                            <!-- Statut du paiement : paye, en_attente, etc. -->
                            <td>
                                <?= htmlspecialchars($paiement["statut"]) ?>
                            </td>

                            <!-- Date d’enregistrement du paiement -->
                            <td>
                                <?= htmlspecialchars($paiement["date_paiement"]) ?>
                            </td>

                            <!-- Action locale pour marquer un paiement comme payé -->
                            <td>
                                <?php if ($paiement["statut"] !== "paye"): ?>

                                    <!--
                                        Ce formulaire envoie l’ID du paiement vers marquer_paye.php.
                                        marquer_paye.php doit ensuite modifier le statut en base.
                                        À utiliser seulement en local ou pour une validation manuelle.
                                    -->
                                    <form action="marquer_paye.php" method="POST">
                                        <input 
                                            type="hidden" 
                                            name="paiement_id" 
                                            value="<?= htmlspecialchars($paiement["id"]) ?>"
                                        >

                                        <button type="submit" class="petit-bouton">
                                            Marquer payé
                                        </button>
                                    </form>

                                <?php else: ?>

                                    <!-- Si le paiement est déjà payé, on n’affiche plus le bouton -->
                                    Déjà payé

                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>

</main>

</body>
</html>