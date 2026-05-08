<?php
// inscription.php
// Page permettant à un utilisateur de créer un compte.

session_start();
require_once "connexion.php";

// Code secret pour créer un compte administrateur.
// Ne partagez ce code qu'avec les personnes autorisées.
$codeAdminSecret = "ADMIN2026";

$messageErreur = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nom = trim($_POST["nom"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $motDePasse = $_POST["mot_de_passe"] ?? "";
    $confirmation = $_POST["confirmation"] ?? "";
    $adminCode = trim($_POST["admin_code"] ?? "");

    if ($nom === "" || $email === "" || $motDePasse === "" || $confirmation === "") {
        $messageErreur = "Veuillez remplir tous les champs.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $messageErreur = "Adresse email invalide.";
    } elseif (strlen($motDePasse) < 6) {
        $messageErreur = "Le mot de passe doit contenir au moins 6 caractères.";
    } elseif ($motDePasse !== $confirmation) {
        $messageErreur = "Les mots de passe ne correspondent pas.";
    } elseif ($adminCode !== "" && $adminCode !== $codeAdminSecret) {
        $messageErreur = "Code d'administration incorrect.";
    } else {
        $requete = $connexion->prepare("
            SELECT id 
            FROM utilisateurs 
            WHERE email = :email
            LIMIT 1
        ");

        $requete->execute([
            ":email" => $email
        ]);

        $utilisateurExiste = $requete->fetch(PDO::FETCH_ASSOC);

        if ($utilisateurExiste) {
            $messageErreur = "Cet email est déjà utilisé.";
        } else {
            $motDePasseHash = password_hash($motDePasse, PASSWORD_DEFAULT);
            $role = $adminCode === $codeAdminSecret ? "admin" : "client";

            $requeteInsertion = $connexion->prepare("
                INSERT INTO utilisateurs (
                    nom,
                    email,
                    mot_de_passe,
                    role
                ) VALUES (
                    :nom,
                    :email,
                    :mot_de_passe,
                    :role
                )
            ");

            $requeteInsertion->execute([
                ":nom" => $nom,
                ":email" => $email,
                ":mot_de_passe" => $motDePasseHash,
                ":role" => $role
            ]);

            $utilisateurId = $connexion->lastInsertId();

            $_SESSION["utilisateur_id"] = $utilisateurId;
            $_SESSION["utilisateur_nom"] = $nom;
            $_SESSION["utilisateur_email"] = $email;
            $_SESSION["utilisateur_role"] = $role;

            $retour = $_SESSION["retour_apres_connexion"] ?? "index.php";
            unset($_SESSION["retour_apres_connexion"]);

            header("Location: " . $retour);
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Inscription - Maison Ted</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #fff7f4;
            color: #2f2f2f;
            margin: 0;
        }

        .conteneur-auth {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px;
        }

        .carte-auth {
            width: 100%;
            max-width: 480px;
            background: #ffffff;
            padding: 35px;
            border-radius: 24px;
            box-shadow: 0 18px 45px rgba(20, 20, 20, 0.10);
        }

        .carte-auth h1 {
            margin-bottom: 10px;
            color: #141414;
        }

        .groupe-champ {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-bottom: 16px;
        }

        .groupe-champ label {
            font-weight: 700;
        }

        .groupe-champ input {
            border: 1px solid #ece3df;
            border-radius: 14px;
            padding: 13px 15px;
            outline: none;
        }

        .groupe-champ input:focus {
            border-color: #ee1c47;
        }

        .bouton-auth {
            width: 100%;
            border: none;
            border-radius: 999px;
            padding: 14px 20px;
            background: #ee1c47;
            color: #ffffff;
            font-weight: 800;
            cursor: pointer;
        }

        .message-erreur {
            background: #fff0f3;
            color: #b00020;
            padding: 12px;
            border-radius: 14px;
            margin-bottom: 16px;
            font-weight: 700;
        }

        .lien-auth {
            margin-top: 18px;
            text-align: center;
        }

        .lien-auth a {
            color: #ee1c47;
            font-weight: 800;
            text-decoration: none;
        }
    </style>
</head>
<body>

<main class="conteneur-auth">
    <section class="carte-auth">
        <h1>Créer un compte</h1>
        <p>Inscrivez-vous pour pouvoir finaliser votre paiement.</p>

        <?php if ($messageErreur !== ""): ?>
            <div class="message-erreur">
                <?= htmlspecialchars($messageErreur) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="inscription.php">
            <div class="groupe-champ">
                <label for="nom">Nom complet</label>
                <input type="text" id="nom" name="nom" required>
            </div>

            <div class="groupe-champ">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>

            <div class="groupe-champ">
                <label for="mot_de_passe">Mot de passe</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" required>
            </div>

            <div class="groupe-champ">
                <label for="confirmation">Confirmer le mot de passe</label>
                <input type="password" id="confirmation" name="confirmation" required>
            </div>

            <div class="groupe-champ">
                <label for="admin_code">Code d'administration (optionnel)</label>
                <input type="text" id="admin_code" name="admin_code" placeholder="Entrez le code admin si vous en avez un">
                <small>Si vous possédez le code secret, votre compte sera créé en tant qu'administrateur.</small>
            </div>

            <button type="submit" class="bouton-auth">S’inscrire</button>
        </form>

        <p class="lien-auth">
            Déjà un compte ?
            <a href="connexion_utilisateur.php">Se connecter</a>
        </p>
    </section>
</main>

</body>
</html>