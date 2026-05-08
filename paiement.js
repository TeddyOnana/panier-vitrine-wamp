// paiement.js
// Ce fichier fait une vérification simple avant l'envoi du formulaire de paiement.
// Il empêche l'utilisateur de continuer si aucun moyen de paiement n'est choisi
// ou si le numéro de paiement est vide pour Orange Money / MTN Money.


// Sélection du formulaire de paiement dans la page paiement.php.
// Il correspond à l'élément HTML qui a : id="formulaire-paiement"
const formulairePaiement = document.querySelector("#formulaire-paiement");


// Sélection du champ téléphone utilisé pour Orange Money ou MTN Mobile Money.
// Il correspond à l'élément HTML qui a : id="telephone_paiement"
const telephonePaiement = document.querySelector("#telephone_paiement");


// On écoute l'événement "submit" du formulaire.
// Cet événement se déclenche quand l'utilisateur clique sur le bouton de paiement.
formulairePaiement?.addEventListener("submit", (evenement) => {

    // On cherche le moyen de paiement sélectionné.
    // Le sélecteur :checked permet de récupérer uniquement le bouton radio coché.
    const methodeChoisie = document.querySelector('input[name="methode_paiement"]:checked');


    // Si aucun moyen de paiement n'est choisi,
    // on bloque l'envoi du formulaire.
    if (!methodeChoisie) {
        evenement.preventDefault();
        alert("Veuillez choisir un moyen de paiement.");
        return;
    }


    // Si l'utilisateur choisit Orange Money ou MTN Money,
    // le numéro de paiement devient obligatoire.
    if (
        (methodeChoisie.value === "orange_money" || methodeChoisie.value === "mtn_money") &&
        telephonePaiement.value.trim() === ""
    ) {
        // On bloque l'envoi du formulaire.
        evenement.preventDefault();

        // On affiche un message d'erreur à l'utilisateur.
        alert("Veuillez renseigner le numéro de paiement.");
    }
});