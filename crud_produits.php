<?php
// crud_produits.php
// Page d'administration des produits.
//
// Cette page permet de faire un CRUD complet :
// C = Create  → ajouter un produit
// R = Read    → afficher les produits
// U = Update  → modifier un produit
// D = Delete  → supprimer un produit
//
// Elle permet aussi de choisir si un produit doit apparaître
// dans la section "Tendances" de la page d'accueil.

// On démarre la session.
// Elle sera utile si on veut protéger cette page pour les administrateurs.
session_start();

// Connexion à la base de données.
// Le fichier connexion.php doit contenir la variable $connexion avec PDO.
require_once "connexion.php";

// ----------------------------------------------------
// FONCTION D'UPLOAD D'IMAGE
// ----------------------------------------------------
// Cette fonction reçoit une image depuis le formulaire,
// la vérifie, la renomme, puis l'enregistre dans uploads/produits/.
//
// Si aucune nouvelle image n'est envoyée, elle garde l'image actuelle.
function envoyerImageProduit($nomChamp, $imageActuelle = null) {

    // Si aucun fichier n'est envoyé, on garde l'image actuelle.
    if (
        !isset($_FILES[$nomChamp]) ||
        $_FILES[$nomChamp]["error"] === UPLOAD_ERR_NO_FILE
    ) {
        return $imageActuelle;
    }

    // Si PHP détecte une erreur d'upload, on arrête.
    if ($_FILES[$nomChamp]["error"] !== UPLOAD_ERR_OK) {
        die("Erreur : problème lors de l'envoi de l'image.");
    }

    // Taille maximale autorisée : 2 Mo.
    $tailleMax = 2 * 1024 * 1024;

    if ($_FILES[$nomChamp]["size"] > $tailleMax) {
        die("Erreur : l'image ne doit pas dépasser 2 Mo.");
    }

    // Vérification du type MIME réel du fichier.
    // C'est plus fiable que de vérifier seulement l'extension.
    $typeMime = mime_content_type($_FILES[$nomChamp]["tmp_name"]);

    // Types autorisés.
    $typesAutorises = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];

    if (!array_key_exists($typeMime, $typesAutorises)) {
        die("Erreur : seuls les formats JPG, PNG et WEBP sont autorisés.");
    }

    // Dossier de destination côté serveur.
    $dossierDestination = __DIR__ . "/uploads/produits/";

    // Si le dossier n'existe pas, on le crée automatiquement.
    if (!is_dir($dossierDestination)) {
        mkdir($dossierDestination, 0777, true);
    }

    // Création d'un nom unique pour éviter les conflits entre fichiers.
    $extension = $typesAutorises[$typeMime];
    $nomFichier = "produit_" . time() . "_" . random_int(1000, 9999) . "." . $extension;

    // Chemin complet côté serveur.
    $cheminServeur = $dossierDestination . $nomFichier;

    // Chemin enregistré en base de données.
    $cheminBaseDeDonnees = "uploads/produits/" . $nomFichier;

    // Déplacement du fichier temporaire vers le dossier final.
    if (!move_uploaded_file($_FILES[$nomChamp]["tmp_name"], $cheminServeur)) {
        die("Erreur : impossible d'enregistrer l'image.");
    }

    // On retourne le chemin qui sera stocké dans MySQL.
    return $cheminBaseDeDonnees;
}


// ----------------------------------------------------
// PROTECTION ADMINNELLE
// ----------------------------------------------------
// Cette page est réservée aux administrateurs.
// Si l'utilisateur n'est pas connecté, on le redirige vers la page de connexion.
// Si l'utilisateur est connecté mais n'est pas admin, on le renvoie vers l'accueil.
if (!isset($_SESSION["utilisateur_id"])) {
    $_SESSION["retour_apres_connexion"] = "crud_produits.php";
    header("Location: connexion_utilisateur.php");
    exit;
}

if (($_SESSION["utilisateur_role"] ?? "") !== "admin") {
    header("Location: index.php");
    exit;
}


// Message affiché après ajout, modification, suppression ou erreur.
$message = "";


// ----------------------------------------------------
// SUPPRESSION D'UN PRODUIT
// ----------------------------------------------------
// Si le formulaire envoie action=supprimer, on supprime le produit.
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "supprimer") {

    // Récupération de l'identifiant du produit à supprimer.
    $produitId = (int) ($_POST["produit_id"] ?? 0);

    // On supprime seulement si l'ID est valide.
    if ($produitId > 0) {

        // Requête préparée pour supprimer le produit.
        $requeteSuppression = $connexion->prepare("
            DELETE FROM produits
            WHERE id = :id
        ");

        // Exécution de la suppression.
        $requeteSuppression->execute([
            ":id" => $produitId
        ]);

        // Redirection pour éviter de renvoyer le formulaire en rechargeant la page.
        header("Location: crud_produits.php?message=supprime");
        exit;
    }
}


// ----------------------------------------------------
// AJOUT OU MODIFICATION D'UN PRODUIT
// ----------------------------------------------------
// Si le formulaire envoie action=enregistrer, on ajoute ou modifie un produit.
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "enregistrer") {

    // Récupération des champs envoyés par le formulaire.
    $produitId = (int) ($_POST["produit_id"] ?? 0);
    $nom = trim($_POST["nom"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $prix = (int) ($_POST["prix"] ?? 0);
    $categorie = trim($_POST["categorie"] ?? "");
    $stock = (int) ($_POST["stock"] ?? 0);
    $statut = trim($_POST["statut"] ?? "disponible");
    // Image actuelle en cas de modification.
// Si l'utilisateur ne choisit pas une nouvelle image,
// on garde l'ancienne image.
$imageActuelle = trim($_POST["image_actuelle"] ?? "");

// Upload de la nouvelle image si elle existe.
// Sinon, on garde l'image actuelle.
$image = envoyerImageProduit("image", $imageActuelle);


    // Champ tendance :
    // 0 = le produit apparaît seulement dans boutique.php
    // 1 = le produit apparaît dans boutique.php + la section Tendances de index.php
    $estTendance = (int) ($_POST["est_tendance"] ?? 0);

    // Sécurité simple : on accepte uniquement 0 ou 1.
    if ($estTendance !== 0 && $estTendance !== 1) {
        $estTendance = 0;
    }

    // Vérification des champs obligatoires.
    if ($nom === "" || $prix <= 0 || $categorie === "") {
        $message = "Erreur : le nom, le prix et la catégorie sont obligatoires.";
    } else {

        // ----------------------------------------------------
        // MODIFICATION D'UN PRODUIT EXISTANT
        // ----------------------------------------------------
        // Si produit_id > 0, cela veut dire qu'on modifie un produit.
        if ($produitId > 0) {

            // Requête de modification.
            $requeteModification = $connexion->prepare("
                UPDATE produits
                SET
                    nom = :nom,
                    description = :description,
                    prix = :prix,
                    categorie = :categorie,
                    image = :image,
                    stock = :stock,
                    statut = :statut,
                    est_tendance = :est_tendance
                WHERE id = :id
            ");

            // Exécution de la modification.
            $requeteModification->execute([
                ":nom" => $nom,
                ":description" => $description !== "" ? $description : null,
                ":prix" => $prix,
                ":categorie" => $categorie,
                ":image" => $image !== "" ? $image : null,
                ":stock" => $stock,
                ":statut" => $statut,
                ":est_tendance" => $estTendance,
                ":id" => $produitId
            ]);

            // Redirection avec message de succès.
            header("Location: crud_produits.php?message=modifie");
            exit;
        }


        // ----------------------------------------------------
        // AJOUT D'UN NOUVEAU PRODUIT
        // ----------------------------------------------------
        // Si produit_id vaut 0, cela veut dire qu'on ajoute un nouveau produit.
        $requeteAjout = $connexion->prepare("
            INSERT INTO produits (
                nom,
                description,
                prix,
                categorie,
                image,
                stock,
                statut,
                est_tendance
            ) VALUES (
                :nom,
                :description,
                :prix,
                :categorie,
                :image,
                :stock,
                :statut,
                :est_tendance
            )
        ");

        // Exécution de l'ajout.
        $requeteAjout->execute([
            ":nom" => $nom,
            ":description" => $description !== "" ? $description : null,
            ":prix" => $prix,
            ":categorie" => $categorie,
            ":image" => $image !== "" ? $image : null,
            ":stock" => $stock,
            ":statut" => $statut,
            ":est_tendance" => $estTendance
        ]);

        // Redirection avec message de succès.
        header("Location: crud_produits.php?message=ajoute");
        exit;
    }
}


// ----------------------------------------------------
// RÉCUPÉRATION DU PRODUIT À MODIFIER
// ----------------------------------------------------
// Si l'URL contient ?modifier=ID, on récupère ce produit
// pour préremplir le formulaire.
$produitAModifier = null;

if (isset($_GET["modifier"])) {

    // On convertit l'ID reçu dans l'URL en nombre entier.
    $idModification = (int) $_GET["modifier"];

    if ($idModification > 0) {

        // Requête pour récupérer le produit demandé.
        $requeteProduit = $connexion->prepare("
            SELECT *
            FROM produits
            WHERE id = :id
            LIMIT 1
        ");

        $requeteProduit->execute([
            ":id" => $idModification
        ]);

        $produitAModifier = $requeteProduit->fetch(PDO::FETCH_ASSOC);
    }
}


// ----------------------------------------------------
// RÉCUPÉRATION DE TOUS LES PRODUITS
// ----------------------------------------------------
// On récupère tous les produits pour les afficher dans le tableau.
$requeteProduits = $connexion->query("
    SELECT *
    FROM produits
    ORDER BY date_creation DESC
");

$produits = $requeteProduits->fetchAll(PDO::FETCH_ASSOC);


// ----------------------------------------------------
// MESSAGES APRÈS ACTION
// ----------------------------------------------------
// Ces messages apparaissent après une redirection.
if (isset($_GET["message"])) {
    if ($_GET["message"] === "ajoute") {
        $message = "Produit ajouté avec succès.";
    } elseif ($_GET["message"] === "modifie") {
        $message = "Produit modifié avec succès.";
    } elseif ($_GET["message"] === "supprime") {
        $message = "Produit supprimé avec succès.";
    }
}


// Fonction pour afficher les prix au format FCFA.
// Exemple : 80000 devient "80 000 FCFA".
function afficherPrix($montant) {
    return number_format((int) $montant, 0, ',', ' ') . " FCFA";
}


// Fonction simple pour sécuriser l'affichage HTML.
// Cela évite d'écrire htmlspecialchars partout.
function e($valeur) {
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}


// Sert à savoir si le message affiché est une erreur.
$estMessageErreur = substr($message, 0, 6) === "Erreur";
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">

    <title>CRUD Produits - Maison Ted</title>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>
        /* Réinitialisation de base */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Style général de la page */
        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #fff7f4;
            color: #2f2f2f;
            line-height: 1.6;
        }

        /* Liens sans soulignement */
        a {
            color: inherit;
            text-decoration: none;
        }

        /* En-tête de la page admin */
        .entete-admin {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            padding: 18px 8%;
            background: #ffffff;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.06);
        }

        /* Logo admin */
        .logo-admin {
            font-size: 1.3rem;
            font-weight: 800;
            color: #141414;
        }

        /* Navigation admin */
        .liens-admin {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
            font-weight: 700;
        }

        .liens-admin a {
            color: #ee1c47;
        }

        /* Conteneur principal */
        .conteneur-crud {
            padding: 45px 8%;
        }

        /* Titre de la page */
        .titre-page {
            margin-bottom: 28px;
        }

        .titre-page p {
            color: #ee1c47;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            font-size: 0.85rem;
        }

        .titre-page h1 {
            color: #141414;
            font-size: clamp(2rem, 4vw, 3rem);
        }

        /* Grille contenant formulaire + tableau */
        .grille-crud {
            display: grid;
            grid-template-columns: 420px minmax(0, 1fr);
            gap: 28px;
            align-items: flex-start;
        }

        /* Cartes blanches */
        .carte-formulaire,
        .carte-liste {
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 18px 45px rgba(20, 20, 20, 0.10);
            padding: 28px;
        }

        .carte-formulaire h2,
        .carte-liste h2 {
            color: #141414;
            margin-bottom: 18px;
        }

        /* Message succès ou erreur */
        .message {
            padding: 14px;
            border-radius: 14px;
            background: #e9f8ef;
            color: #126b34;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .message.erreur {
            background: #fff0f3;
            color: #b00020;
        }

        /* Groupe de champ formulaire */
        .groupe-champ {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-bottom: 16px;
        }

        .groupe-champ label {
            font-weight: 700;
            color: #141414;
        }

        .groupe-champ input,
        .groupe-champ textarea,
        .groupe-champ select {
            width: 100%;
            border: 1px solid #ece3df;
            border-radius: 14px;
            padding: 12px 14px;
            outline: none;
            font: inherit;
        }

        .groupe-champ input:focus,
        .groupe-champ textarea:focus,
        .groupe-champ select:focus {
            border-color: #ee1c47;
        }

        /* Deux champs côte à côte */
        .ligne-champs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        /* Boutons */
        .bouton-principal,
        .bouton-secondaire,
        .bouton-danger {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: none;
            border-radius: 999px;
            padding: 11px 16px;
            font-weight: 800;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.95rem;
        }

        .bouton-principal {
            width: 100%;
            background: #ee1c47;
            color: #ffffff;
        }

        .bouton-secondaire {
            background: #141414;
            color: #ffffff;
        }

        .bouton-danger {
            background: #fff0f3;
            color: #ee1c47;
        }

        .actions-formulaire {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        /* Tableau responsive */
        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1050px;
        }

        th,
        td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ece3df;
            vertical-align: top;
        }

        th {
            background: #fff7f4;
            color: #141414;
        }

        /* Miniature image produit */
        .image-produit-admin {
            width: 70px;
            height: 70px;
            border-radius: 12px;
            overflow: hidden;
            background: #fff7f4;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #707070;
            font-size: 0.8rem;
            font-weight: 700;
        }

        .image-produit-admin img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Badges */
        .badge {
            display: inline-flex;
            padding: 5px 10px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 800;
            background: #fff0f3;
            color: #ee1c47;
            white-space: nowrap;
        }

        .badge.disponible,
        .badge.oui {
            background: #e9f8ef;
            color: #126b34;
        }

        .badge.non {
            background: #fff0f3;
            color: #ee1c47;
        }

        /* Actions du tableau */
        .actions-tableau {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        /* Responsive tablette */
        @media (max-width: 1100px) {
            .grille-crud {
                grid-template-columns: 1fr;
            }
        }

        /* Responsive mobile */
        @media (max-width: 700px) {
            .entete-admin {
                flex-direction: column;
                align-items: flex-start;
            }

            .conteneur-crud {
                padding: 28px 5%;
            }

            .ligne-champs {
                grid-template-columns: 1fr;
            }
        }

        /* Aperçu de l'image actuelle pendant la modification d'un produit */
.apercu-image-actuelle {
    margin-top: 10px;
}

.apercu-image-actuelle p {
    font-size: 0.9rem;
    color: #707070;
    margin-bottom: 8px;
}

.apercu-image-actuelle img {
    width: 120px;
    height: 120px;
    object-fit: cover;
    border-radius: 14px;
    border: 1px solid #ece3df;
}
    </style>
</head>

<body>

<!-- En-tête de l'administration -->
<header class="entete-admin">

    <!-- Retour vers le tableau de bord admin -->
    <a href="crud_produits.php" class="logo-admin">Maison Ted</a>

    <!-- Navigation interne à l'administration -->
    <nav class="liens-admin">
        <a href="crud_produits.php">Produits</a>
        <a href="admin_paiements.php">Paiements</a>
        <a href="liste_commandes_panier.php">Commandes</a>
        <a href="deconnexion.php">Déconnexion</a>
    </nav>
</header>


<main class="conteneur-crud">

    <!-- Titre de la page -->
    <section class="titre-page">
        <p>Administration</p>
        <h1>Gestion des produits</h1>
    </section>


    <!-- Message de succès ou d'erreur -->
    <?php if ($message !== ""): ?>
        <div class="message <?= $estMessageErreur ? 'erreur' : '' ?>">
            <?= e($message) ?>
        </div>
    <?php endif; ?>


    <div class="grille-crud">

        <!-- ===================================================== -->
        <!-- FORMULAIRE AJOUT / MODIFICATION -->
        <!-- ===================================================== -->
        <section class="carte-formulaire">

            <h2>
                <?= $produitAModifier ? "Modifier le produit" : "Ajouter un produit" ?>
            </h2>

            <!-- 
                Le même formulaire sert à ajouter ou modifier.
                Si produit_id vaut 0, on ajoute.
                Si produit_id contient un ID, on modifie.
            -->
            <!-- 
    enctype="multipart/form-data" est obligatoire
    pour envoyer une image avec un formulaire PHP.
-->
<form method="POST" action="crud_produits.php" enctype="multipart/form-data">

                <!-- Champ caché qui indique l'action à effectuer -->
                <input type="hidden" name="action" value="enregistrer">

                <!-- ID du produit à modifier. 0 veut dire : nouveau produit. -->
                <input
                    type="hidden"
                    name="produit_id"
                    value="<?= e($produitAModifier["id"] ?? 0) ?>"
                >


                <!-- Nom du produit -->
                <div class="groupe-champ">
                    <label for="nom">Nom du produit</label>

                    <input
                        type="text"
                        id="nom"
                        name="nom"
                        value="<?= e($produitAModifier["nom"] ?? "") ?>"
                        required
                    >
                </div>


                <!-- Description du produit -->
                <div class="groupe-champ">
                    <label for="description">Description</label>

                    <textarea
                        id="description"
                        name="description"
                        rows="4"
                    ><?= e($produitAModifier["description"] ?? "") ?></textarea>
                </div>


                <!-- Prix et stock -->
                <div class="ligne-champs">

                    <div class="groupe-champ">
                        <label for="prix">Prix</label>

                        <input
                            type="number"
                            id="prix"
                            name="prix"
                            min="1"
                            value="<?= e($produitAModifier["prix"] ?? "") ?>"
                            required
                        >
                    </div>

                    <div class="groupe-champ">
                        <label for="stock">Stock</label>

                        <input
                            type="number"
                            id="stock"
                            name="stock"
                            min="0"
                            value="<?= e($produitAModifier["stock"] ?? 0) ?>"
                        >
                    </div>
                </div>


                <!-- Catégorie du produit -->
                <div class="groupe-champ">
                    <label for="categorie">Catégorie</label>

                    <select id="categorie" name="categorie" required>
                        <?php
                            // Catégorie actuelle en cas de modification.
                            $categorieActuelle = $produitAModifier["categorie"] ?? "";

                            // Liste des catégories disponibles.
                            $categories = ["femme", "homme", "accessoires", "enfant"];
                        ?>

                        <option value="">Choisir une catégorie</option>

                        <?php foreach ($categories as $categorie): ?>
                            <option
                                value="<?= e($categorie) ?>"
                                <?= $categorieActuelle === $categorie ? "selected" : "" ?>
                            >
                                <?= e(ucfirst($categorie)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>


                <!-- Chemin de l'image -->
              <!-- Champ d'image du produit -->
<div class="groupe-champ">
    <label for="image">Image du produit</label>

    <!-- 
        Champ caché qui garde l'ancienne image.
        Utile quand on modifie un produit sans changer son image.
    -->
    <input
        type="hidden"
        name="image_actuelle"
        value="<?= e($produitAModifier["image"] ?? "") ?>"
    >

    <!-- 
        Champ fichier.
        accept limite le choix aux images.
    -->
    <input
        type="file"
        id="image"
        name="image"
        accept="image/jpeg,image/png,image/webp"
    >

    <?php if (!empty($produitAModifier["image"])): ?>
        <!-- Aperçu de l'image actuelle pendant la modification -->
        <div class="apercu-image-actuelle">
            <p>Image actuelle :</p>
            <img 
                src="<?= e($produitAModifier["image"]) ?>" 
                alt="<?= e($produitAModifier["nom"] ?? "Image produit") ?>"
            >
        </div>
    <?php endif; ?>
</div>


                <!-- Statut du produit -->
                <div class="groupe-champ">
                    <label for="statut">Statut</label>

                    <select id="statut" name="statut">
                        <?php
                            // Statut actuel en cas de modification.
                            $statutActuel = $produitAModifier["statut"] ?? "disponible";
                        ?>

                        <option value="disponible" <?= $statutActuel === "disponible" ? "selected" : "" ?>>
                            Disponible
                        </option>

                        <option value="indisponible" <?= $statutActuel === "indisponible" ? "selected" : "" ?>>
                            Indisponible
                        </option>
                    </select>
                </div>


                <!-- Choix tendance ou non -->
                <div class="groupe-champ">
                    <label for="est_tendance">Afficher en tendance ?</label>

                    <select id="est_tendance" name="est_tendance">
                        <?php
                            // Valeur actuelle en cas de modification.
                            // 0 = non tendance, 1 = tendance.
                            $estTendanceActuel = $produitAModifier["est_tendance"] ?? 0;
                        ?>

                        <option value="0" <?= (int) $estTendanceActuel === 0 ? "selected" : "" ?>>
                            Non, seulement dans la boutique
                        </option>

                        <option value="1" <?= (int) $estTendanceActuel === 1 ? "selected" : "" ?>>
                            Oui, afficher aussi en tendance
                        </option>
                    </select>
                </div>


                <!-- Boutons du formulaire -->
                <div class="actions-formulaire">

                    <button type="submit" class="bouton-principal">
                        <?= $produitAModifier ? "Modifier le produit" : "Ajouter le produit" ?>
                    </button>

                    <?php if ($produitAModifier): ?>
                        <a href="crud_produits.php" class="bouton-secondaire">
                            Annuler la modification
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </section>


        <!-- ===================================================== -->
        <!-- LISTE DES PRODUITS -->
        <!-- ===================================================== -->
        <section class="carte-liste">

            <h2>Liste des produits</h2>

            <?php if (count($produits) === 0): ?>

                <!-- Message si aucun produit n'existe dans la base -->
                <p>Aucun produit enregistré pour le moment.</p>

            <?php else: ?>

                <!-- Tableau responsive -->
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Nom</th>
                                <th>Catégorie</th>
                                <th>Tendance</th>
                                <th>Prix</th>
                                <th>Stock</th>
                                <th>Statut</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            <!-- Boucle sur chaque produit -->
                            <?php foreach ($produits as $produit): ?>

                                <tr>

                                    <!-- Image du produit -->
                                    <td>
                                        <div class="image-produit-admin">
                                            <?php if (!empty($produit["image"])): ?>

                                                <img
                                                    src="<?= e($produit["image"]) ?>"
                                                    alt="<?= e($produit["nom"]) ?>"
                                                >

                                            <?php else: ?>

                                                Photo

                                            <?php endif; ?>
                                        </div>
                                    </td>


                                    <!-- Nom + description -->
                                    <td>
                                        <strong><?= e($produit["nom"]) ?></strong><br>
                                        <small><?= e($produit["description"] ?? "") ?></small>
                                    </td>


                                    <!-- Catégorie -->
                                    <td>
                                        <?= e($produit["categorie"]) ?>
                                    </td>


                                    <!-- Tendance -->
                                    <td>
                                        <?php if ((int) ($produit["est_tendance"] ?? 0) === 1): ?>

                                            <span class="badge oui">Oui</span>

                                        <?php else: ?>

                                            <span class="badge non">Non</span>

                                        <?php endif; ?>
                                    </td>


                                    <!-- Prix -->
                                    <td>
                                        <?= afficherPrix($produit["prix"]) ?>
                                    </td>


                                    <!-- Stock -->
                                    <td>
                                        <?= e($produit["stock"]) ?>
                                    </td>


                                    <!-- Statut -->
                                    <td>
                                        <span class="badge <?= $produit["statut"] === "disponible" ? "disponible" : "non" ?>">
                                            <?= e($produit["statut"]) ?>
                                        </span>
                                    </td>


                                    <!-- Date de création -->
                                    <td>
                                        <?= e($produit["date_creation"]) ?>
                                    </td>


                                    <!-- Actions : modifier / supprimer -->
                                    <td>
                                        <div class="actions-tableau">

                                            <!-- Lien de modification -->
                                            <a
                                                href="crud_produits.php?modifier=<?= e($produit["id"]) ?>"
                                                class="bouton-secondaire"
                                            >
                                                Modifier
                                            </a>

                                            <!-- Formulaire de suppression -->
                                            <form
                                                method="POST"
                                                action="crud_produits.php"
                                                onsubmit="return confirm('Voulez-vous vraiment supprimer ce produit ?');"
                                            >
                                                <input type="hidden" name="action" value="supprimer">

                                                <input
                                                    type="hidden"
                                                    name="produit_id"
                                                    value="<?= e($produit["id"]) ?>"
                                                >

                                                <button type="submit" class="bouton-danger">
                                                    Supprimer
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>
                    </table>
                </div>

            <?php endif; ?>
        </section>
    </div>
</main>

</body>
</html>