// panier.js
// Ce fichier sert à la fois sur la page vitrine et sur la page panier.
// Sur la vitrine : il ajoute les produits au panier.
// Sur panier.php : il affiche le panier, les quantités et prépare l'envoi vers PHP.

const nomStockagePanier = "panierMaisonTed";

const listeArticlesPanier = document.querySelector("#liste-articles-panier");
const messagePanierVide = document.querySelector("#message-panier-vide");
const totalPanier = document.querySelector("#total-panier");
const nombreArticles = document.querySelector("#nombre-articles");
const compteurPanier = document.querySelector("#compteur-panier");
const boutonViderPanier = document.querySelector("#bouton-vider-panier");
const formulaireClient = document.querySelector("#formulaire-client");
const champArticlesPanier = document.querySelector("#articles-panier");
const boutonValider = document.querySelector("#bouton-valider");

// Sécurise l'affichage des textes dans le HTML.
function echapperHtml(texte) {
    return String(texte)
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
}

// Récupère le panier depuis le navigateur.
function recupererPanier() {
    const panierJson = localStorage.getItem(nomStockagePanier);

    if (!panierJson) {
        return [];
    }

    try {
        return JSON.parse(panierJson);
    } catch (erreur) {
        return [];
    }
}

// Enregistre le panier dans le navigateur.
function enregistrerPanier(panier) {
    localStorage.setItem(nomStockagePanier, JSON.stringify(panier));
}

// Formate un prix en FCFA.
function formaterPrix(montant) {
    return new Intl.NumberFormat("fr-FR").format(Number(montant)) + " FCFA";
}

// Met à jour le compteur du panier dans l'en-tête.
function mettreAJourCompteurPanier() {
    const panier = recupererPanier();
    const totalQuantite = panier.reduce((somme, article) => somme + Number(article.quantite || 0), 0);

    if (compteurPanier) {
        compteurPanier.textContent = totalQuantite;
    }
}

// Ajoute un produit au panier.
function ajouterAuPanier(nomProduit, prixProduit, imageProduit = "") {
    const panier = recupererPanier();

    const nom = String(nomProduit || "").trim();
    const prix = Number(prixProduit || 0);

    if (nom === "" || prix <= 0) {
        alert("Produit invalide.");
        return;
    }

    const articleExistant = panier.find((article) => article.nom === nom);

    if (articleExistant) {
        articleExistant.quantite += 1;
    } else {
        panier.push({
            nom: nom,
            prix: prix,
            image: imageProduit,
            quantite: 1
        });
    }

    enregistrerPanier(panier);
    mettreAJourCompteurPanier();

    alert("Produit ajouté au panier.");
}

// Active tous les boutons .bouton-ajouter-panier présents sur la vitrine.
document.querySelectorAll(".bouton-ajouter-panier").forEach((bouton) => {
    bouton.addEventListener("click", () => {
        ajouterAuPanier(
            bouton.dataset.nom,
            bouton.dataset.prix,
            bouton.dataset.image || ""
        );
    });
});

// Affiche la page panier.
function afficherPanier() {
    // Si on n'est pas sur panier.php, on met seulement le compteur à jour.
    if (!listeArticlesPanier) {
        mettreAJourCompteurPanier();
        return;
    }

    const panier = recupererPanier();

    listeArticlesPanier.innerHTML = "";

    if (panier.length === 0) {
        messagePanierVide.style.display = "block";
        boutonValider.disabled = true;
    } else {
        messagePanierVide.style.display = "none";
        boutonValider.disabled = false;
    }

    let total = 0;
    let quantiteTotale = 0;

    panier.forEach((article, index) => {
        const prix = Number(article.prix || 0);
        const quantite = Number(article.quantite || 0);
        const totalLigne = prix * quantite;

        total += totalLigne;
        quantiteTotale += quantite;

        const nomSecurise = echapperHtml(article.nom);
        const imageSecurisee = echapperHtml(article.image || "");

        const carteArticle = document.createElement("article");
        carteArticle.className = "article-panier";

        carteArticle.innerHTML = `
            <div class="image-article-panier">
                ${
                    imageSecurisee
                        ? `<img src="${imageSecurisee}" alt="${nomSecurise}">`
                        : `<span>Photo</span>`
                }
            </div>

            <div class="infos-article-panier">
                <h3>${nomSecurise}</h3>
                <p>${formaterPrix(prix)}</p>
            </div>

            <div class="controle-quantite">
                <button type="button" data-action="moins" data-index="${index}">-</button>
                <span>${quantite}</span>
                <button type="button" data-action="plus" data-index="${index}">+</button>
            </div>

            <strong class="total-ligne">${formaterPrix(totalLigne)}</strong>

            <button type="button" class="bouton-supprimer" data-action="supprimer" data-index="${index}" aria-label="Supprimer cet article">
                <i class='bx bx-trash'></i>
            </button>
        `;

        listeArticlesPanier.appendChild(carteArticle);
    });

    totalPanier.textContent = formaterPrix(total);
    nombreArticles.textContent = quantiteTotale;
    champArticlesPanier.value = JSON.stringify(panier);
    mettreAJourCompteurPanier();
}

// Gère les boutons +, - et supprimer.
listeArticlesPanier?.addEventListener("click", (evenement) => {
    const bouton = evenement.target.closest("button");

    if (!bouton) {
        return;
    }

    const action = bouton.dataset.action;
    const index = Number(bouton.dataset.index);
    const panier = recupererPanier();

    if (!panier[index]) {
        return;
    }

    if (action === "plus") {
        panier[index].quantite += 1;
    }

    if (action === "moins") {
        panier[index].quantite -= 1;

        if (panier[index].quantite <= 0) {
            panier.splice(index, 1);
        }
    }

    if (action === "supprimer") {
        panier.splice(index, 1);
    }

    enregistrerPanier(panier);
    afficherPanier();
});

// Vide le panier.
boutonViderPanier?.addEventListener("click", () => {
    const confirmation = confirm("Voulez-vous vraiment vider le panier ?");

    if (confirmation) {
        enregistrerPanier([]);
        afficherPanier();
    }
});

// Avant d'envoyer le formulaire, on vérifie que le panier n'est pas vide.
formulaireClient?.addEventListener("submit", (evenement) => {
    const panier = recupererPanier();

    if (panier.length === 0) {
        evenement.preventDefault();
        alert("Votre panier est vide.");
        return;
    }

    champArticlesPanier.value = JSON.stringify(panier);
});

afficherPanier();
