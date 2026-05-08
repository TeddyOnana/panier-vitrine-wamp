-- sql_paiement.sql
-- Importer dans phpMyAdmin après sql_panier.sql.

USE maison_ted;

ALTER TABLE commandes_panier
  ADD COLUMN IF NOT EXISTS statut_paiement VARCHAR(30) NOT NULL DEFAULT 'non_paye',
  ADD COLUMN IF NOT EXISTS methode_paiement VARCHAR(50) NULL;

CREATE TABLE IF NOT EXISTS paiements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  commande_id INT NOT NULL,
  methode_paiement VARCHAR(50) NOT NULL,
  telephone_paiement VARCHAR(30) NULL,
  reference_paiement VARCHAR(120) NOT NULL UNIQUE,
  statut VARCHAR(30) NOT NULL DEFAULT 'en_attente',
  message TEXT NULL,
  date_paiement TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (commande_id) REFERENCES commandes_panier(id) ON DELETE CASCADE
);
