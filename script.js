// Sélection des éléments HTML utilisés par le script.
// Le point d'interrogation ?. évite les erreurs si un élément est absent de la page.
const boutonMenu = document.querySelector('#bouton-menu');
const menuNavigation = document.querySelector('#menu-navigation');
const rechercheProduit = document.querySelector('#recherche-produit');
const filtreCategorie = document.querySelector('#filtre-categorie');
const cartesProduit = Array.from(document.querySelectorAll('.carte-produit'));
const messageVide = document.querySelector('#message-vide');

// Ouverture / fermeture du menu mobile quand on clique sur le bouton hamburger.
boutonMenu?.addEventListener('click', () => {
  const menuEstOuvert = menuNavigation.classList.toggle('ouvert');

  boutonMenu.setAttribute('aria-expanded', String(menuEstOuvert));
  boutonMenu.innerHTML = menuEstOuvert
    ? "<i class='bx bx-x'></i>"
    : "<i class='bx bx-menu'></i>";
});

// Ferme automatiquement le menu mobile après un clic sur un lien.
menuNavigation?.querySelectorAll('a').forEach((lien) => {
  lien.addEventListener('click', () => {
    menuNavigation.classList.remove('ouvert');

    boutonMenu?.setAttribute('aria-expanded', 'false');

    if (boutonMenu) {
      boutonMenu.innerHTML = "<i class='bx bx-menu'></i>";
    }
  });
});

// Filtre les produits selon deux critères : texte recherché + catégorie sélectionnée.
function filtrerProduits() {
  const texteRecherche = rechercheProduit?.value.trim().toLowerCase() || '';
  const categorieSelectionnee = filtreCategorie?.value || 'toutes';
  let nombreProduitsVisibles = 0;

  // Chaque carte produit possède data-nom et data-categorie dans le HTML.
  cartesProduit.forEach((carte) => {
    const nomProduit = carte.dataset.nom || '';
    const categorieProduit = carte.dataset.categorie || '';

    const correspondRecherche = nomProduit.includes(texteRecherche);
    const correspondCategorie =
      categorieSelectionnee === 'toutes' || categorieProduit === categorieSelectionnee;

    const doitAfficher = correspondRecherche && correspondCategorie;

    carte.style.display = doitAfficher ? '' : 'none';

    if (doitAfficher) {
      nombreProduitsVisibles += 1;
    }
  });

  // Affiche le message "Aucun produit" seulement si toutes les cartes sont masquées.
  if (messageVide) {
    messageVide.style.display = nombreProduitsVisibles === 0 ? 'block' : 'none';
  }
}

// Lance le filtre dès que l’utilisateur écrit dans la barre de recherche.
rechercheProduit?.addEventListener('input', filtrerProduits);

// Lance le filtre quand l’utilisateur change de catégorie.
filtreCategorie?.addEventListener('change', filtrerProduits);
