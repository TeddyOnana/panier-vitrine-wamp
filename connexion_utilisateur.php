<?php
// connexion_utilisateur.php
// Page permettant à un utilisateur déjà inscrit de se connecter.

session_start();
require_once "connexion.php";

$messageErreur = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $motDePasse = $_POST["mot_de_passe"] ?? "";

    if ($email === "" || $motDePasse === "") {
        $messageErreur = "Veuillez remplir tous les champs.";
    } else {
        $requete = $connexion->prepare("
            SELECT id, nom, email, mot_de_passe, role
            FROM utilisateurs
            WHERE email = :email
            LIMIT 1
        ");

        $requete->execute([
            ":email" => $email
        ]);

        $utilisateur = $requete->fetch(PDO::FETCH_ASSOC);

        if (!$utilisateur || !password_verify($motDePasse, $utilisateur["mot_de_passe"])) {
            $messageErreur = "Email ou mot de passe incorrect.";
        } else {
            $_SESSION["utilisateur_id"] = $utilisateur["id"];
            $_SESSION["utilisateur_nom"] = $utilisateur["nom"];
            $_SESSION["utilisateur_email"] = $utilisateur["email"];
            $_SESSION["utilisateur_role"] = $utilisateur["role"];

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
    <title>Connexion - Maison Ted</title>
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
        <h1>Connexion</h1>
        <p>Connectez-vous pour continuer vers le paiement.</p>

        <?php if ($messageErreur !== ""): ?>
            <div class="message-erreur">
                <?= htmlspecialchars($messageErreur) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="connexion_utilisateur.php">
            <div class="groupe-champ">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>

            <div class="groupe-champ">
                <label for="mot_de_passe">Mot de passe</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" required>
            </div>

            <button type="submit" class="bouton-auth">Se connecter</button>
        </form>

        <p class="lien-auth">
            Pas encore de compte ?
            <a href="inscription.php">Créer un compte</a>
        </p>
    </section>
</main>

</body>
</html>