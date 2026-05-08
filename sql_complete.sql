-- ============================================================
-- BASE DE DONNÉES COMPLÈTE - MAISON TED
-- ============================================================
-- Cette base de données contient toute la structure nécessaire
-- pour le site Maison Ted (vitrine + panier + paiement)
--
-- À importer dans phpMyAdmin avec WAMP en une seule fois.
-- ============================================================

-- Créer la base de données
CREATE DATABASE IF NOT EXISTS maison_ted
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

-- Utiliser la base de données
USE maison_ted;

-- ============================================================
-- TABLE 1 : UTILISATEURS
-- ============================================================
-- Stocke les informations des utilisateurs inscrits.
-- Permet la connexion/inscription des clients.

CREATE TABLE IF NOT EXISTS utilisateurs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  mot_de_passe VARCHAR(255) NOT NULL,
  role VARCHAR(30) NOT NULL DEFAULT 'client' COMMENT 'client ou admin',
  date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_email (email),
  INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 2 : PRODUITS
-- ============================================================
-- Catalogue complet des produits.
-- Inclut les informations d'affichage, prix, stock, etc.

 
-- ============================================================
-- TABLE 3 : COMMANDES PANIER
-- ============================================================
-- Stocke les commandes principales avec les informations client
-- et le statut du paiement.

CREATE TABLE IF NOT EXISTS commandes_panier (
  id INT AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT NULL COMMENT 'Référence optionnelle à l\'utilisateur connecté',
  nom_client VARCHAR(100) NOT NULL,
  telephone VARCHAR(30) NOT NULL,
  email VARCHAR(150) NULL,
  adresse_livraison VARCHAR(255) NULL,
  total INT NOT NULL DEFAULT 0 COMMENT 'Total en centimes',
  statut_paiement VARCHAR(30) NOT NULL DEFAULT 'non_paye',
  methode_paiement VARCHAR(50) NULL COMMENT 'orangemoney, moov, virement, etc.',
  date_commande TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
  INDEX idx_utilisateur_id (utilisateur_id),
  INDEX idx_statut_paiement (statut_paiement),
  INDEX idx_email (email),
  INDEX idx_date_commande (date_commande)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 4 : ARTICLES COMMANDE
-- ============================================================
-- Détail de chaque article dans une commande.
-- Liaison entre les produits commandés et la commande.

CREATE TABLE IF NOT EXISTS articles_commande (
  id INT AUTO_INCREMENT PRIMARY KEY,
  commande_id INT NOT NULL,
  nom_produit VARCHAR(150) NOT NULL,
  prix INT NOT NULL COMMENT 'Prix unitaire en centimes',
  quantite INT NOT NULL,
  total_ligne INT NOT NULL COMMENT 'Prix total en centimes (prix * quantite)',
  date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (commande_id) REFERENCES commandes_panier(id) ON DELETE CASCADE,
  INDEX idx_commande_id (commande_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 5 : PAIEMENTS
-- ============================================================
-- Suivi des paiements et des références de paiement.
-- Permet de tracker les transactions et les statuts.

CREATE TABLE IF NOT EXISTS paiements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  commande_id INT NOT NULL,
  methode_paiement VARCHAR(50) NOT NULL COMMENT 'orangemoney, moov, virement, etc.',
  telephone_paiement VARCHAR(30) NULL COMMENT 'Numéro de téléphone pour paiement mobile',
  reference_paiement VARCHAR(120) NOT NULL UNIQUE COMMENT 'Référence unique du paiement',
  statut VARCHAR(30) NOT NULL DEFAULT 'en_attente' COMMENT 'en_attente, confirme, refuse',
  message TEXT NULL COMMENT 'Message de retour du système de paiement',
  date_paiement TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (commande_id) REFERENCES commandes_panier(id) ON DELETE CASCADE,
  INDEX idx_commande_id (commande_id),
  INDEX idx_statut (statut),
  INDEX idx_reference_paiement (reference_paiement)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DONNÉES D'EXEMPLE (OPTIONNEL)
-- ============================================================
-- Vous pouvez commenter ces lignes si vous ne voulez pas
-- de données de test.

-- Insérer un utilisateur administrateur de test
INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES
('Admin', 'admin@maison-ted.com', '$2y$10$m8pjZqCH5qpQqV6YQqQQe.9v3r6XRzCGQu5QsVVMZzP5pQ6VQqK9a', 'admin');

-- Insérer quelques produits de test
INSERT INTO produits (nom, description, prix, categorie, stock, statut, est_tendance) VALUES
('Chaise Ergonomique', 'Chaise de bureau confortable avec support lombaire', 29999, 'Meubles', 10, 'disponible', 1),
('Lampe LED', 'Lampe LED moderne et économe en énergie', 4999, 'Éclairage', 15, 'disponible', 1),
('Table Basse', 'Table basse en bois massif - Design minimaliste', 19999, 'Meubles', 5, 'disponible', 1),
('Tapis Persan', 'Tapis authentique 200x300cm - Motifs traditionnels', 89999, 'Décoration', 3, 'disponible', 0);

-- ============================================================
-- FIN DE LA BASE DE DONNÉES
-- ============================================================
