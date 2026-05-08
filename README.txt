INSTALLATION AVEC WAMP

1. Démarre WAMP.
   L'icône WAMP doit être verte.

2. Copie le dossier "panier-vitrine-wamp" dans :
   C:\wamp64\www\

3. Ouvre phpMyAdmin :
   http://localhost/phpmyadmin

4. Importe le fichier :
   sql_panier.sql

5. Teste l'exemple de vitrine :
   http://localhost/panier-vitrine-wamp/index-exemple.html

6. Teste la page panier :
   http://localhost/panier-vitrine-wamp/panier.php

7. Consulte les commandes enregistrées :
   http://localhost/panier-vitrine-wamp/liste_commandes_panier.php


COMMENT LIER LE PANIER À TA PAGE VITRINE EXISTANTE

A) Dans l'en-tête de ta page vitrine, ajoute un lien vers le panier :

<a href="panier.php" class="lien-panier">
    <i class='bx bx-cart'></i>
    Panier
    <span id="compteur-panier">0</span>
</a>

B) Sur chaque carte produit, ajoute un bouton comme ceci :

<button
    type="button"
    class="bouton-ajouter-panier"
    data-nom="Ensemble Louis Vuitton Paris"
    data-prix="80000"
    data-image="photoportrait/pexels-ekoagalarov-29946826.jpg">
    Ajouter au panier
</button>

C) Avant la fermeture de </body> de ta page vitrine, ajoute :

<script src="panier.js"></script>

D) Mets ces fichiers dans le même dossier que ta vitrine :
- panier.php
- panier.js
- panier.css
- connexion.php
- enregistrer_panier.php
- liste_commandes_panier.php


IMPORTANT

Cette version est bonne pour apprendre et tester avec WAMP.

Mais pour un vrai site en ligne, il ne faut pas faire confiance aux prix envoyés par le navigateur.
Un client peut modifier le prix dans localStorage.
La vraie version professionnelle doit enregistrer les produits en base de données et calculer les prix côté serveur.
