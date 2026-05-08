-- ============================================================
-- MIGRATION - Ajouter la colonne utilisateur_id
-- ============================================================
-- Ce script ajoute la colonne utilisateur_id à la table commandes_panier
-- si elle n'existe pas déjà.
--
-- Utilisez ce script si votre base de données existante n'a pas cette colonne.
-- ============================================================

USE maison_ted;

ALTER TABLE commandes_panier
ADD COLUMN utilisateur_id INT NULL COMMENT 'Référence optionnelle à l\'utilisateur connecté' AFTER id;

ALTER TABLE commandes_panier
ADD CONSTRAINT fk_commande_utilisateur
FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL;

ALTER TABLE commandes_panier
ADD INDEX idx_utilisateur_id (utilisateur_id);


SELECT '✅ Migration terminée : colonne utilisateur_id ajoutée avec succès' AS statut;
