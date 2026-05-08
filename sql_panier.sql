-- sql_panier.sql
-- À importer dans phpMyAdmin avec WAMP.
-- Cette structure permet d'enregistrer une commande avec plusieurs articles.

CREATE DATABASE IF NOT EXISTS maison_ted
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE maison_ted;

CREATE TABLE IF NOT EXISTS commandes_panier (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom_client VARCHAR(100) NOT NULL,
  telephone VARCHAR(30) NOT NULL,
  email VARCHAR(150) NULL,
  adresse_livraison VARCHAR(255) NULL,
  total INT NOT NULL DEFAULT 0,
  date_commande TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS articles_commande (
  id INT AUTO_INCREMENT PRIMARY KEY,
  commande_id INT NOT NULL,
  nom_produit VARCHAR(150) NOT NULL,
  prix INT NOT NULL,
  quantite INT NOT NULL,
  total_ligne INT NOT NULL,
  FOREIGN KEY (commande_id) REFERENCES commandes_panier(id) ON DELETE CASCADE
);
