-- ===========================================
-- SCRIPT SQL DIRECT - AJOUT COLONNE utilisateur_id
-- ===========================================
-- Copiez-collez ce script directement dans phpMyAdmin
-- ou dans la console MySQL pour ajouter la colonne manquante
-- ===========================================

USE maison_ted;

-- Ajouter la colonne utilisateur_id si elle n'existe pas
ALTER TABLE commandes_panier
ADD COLUMN utilisateur_id INT NULL COMMENT 'Référence optionnelle à l\'utilisateur connecté' AFTER id;

-- Ajouter la clé étrangère vers utilisateurs
ALTER TABLE commandes_panier
ADD CONSTRAINT fk_commande_utilisateur
FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL;

-- Ajouter l'index pour améliorer les performances
ALTER TABLE commandes_panier
ADD INDEX idx_utilisateur_id (utilisateur_id);

-- Message de confirmation
SELECT '✅ Migration terminée : colonne utilisateur_id ajoutée avec succès' AS statut;