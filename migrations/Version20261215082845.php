<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261215082845 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE observation (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, titre VARCHAR(80) NOT NULL, repere VARCHAR(80) DEFAULT NULL, texte_enfant VARCHAR(120) DEFAULT NULL, photo VARCHAR(255) DEFAULT NULL, ordre INTEGER NOT NULL, monde_id INTEGER NOT NULL, CONSTRAINT FK_C576DBE09886F2BB FOREIGN KEY (monde_id) REFERENCES monde (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_C576DBE09886F2BB ON observation (monde_id)');
        $this->addSql('ALTER TABLE ligne_commande ADD COLUMN choix VARCHAR(60) DEFAULT NULL');
        $this->addSql('ALTER TABLE monde ADD COLUMN photo VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE monde ADD COLUMN photo_secondaire VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE monde ADD COLUMN nom_enfant VARCHAR(80) DEFAULT NULL');
        $this->addSql('ALTER TABLE monde ADD COLUMN accroche CLOB DEFAULT NULL');
        $this->addSql('ALTER TABLE monde ADD COLUMN infos_pratiques CLOB DEFAULT NULL');
        $this->addSql('ALTER TABLE monde ADD COLUMN fait_etonnant VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE monde ADD COLUMN tampon VARCHAR(40) DEFAULT NULL');
        $this->addSql('ALTER TABLE monde ADD COLUMN nom_visite VARCHAR(80) DEFAULT NULL');
        $this->addSql('ALTER TABLE monde ADD COLUMN etiquette VARCHAR(40) DEFAULT NULL');
        $this->addSql('ALTER TABLE monde ADD COLUMN photo_carte VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE monde ADD COLUMN bulle VARCHAR(60) DEFAULT NULL');
        $this->addSql('ALTER TABLE monde ADD COLUMN bouton_bulle VARCHAR(60) DEFAULT NULL');
        $this->addSql('ALTER TABLE monde ADD COLUMN secret_mascotte CLOB DEFAULT NULL');
        $this->addSql('ALTER TABLE monde ADD COLUMN etapes_mission CLOB DEFAULT NULL');
        $this->addSql('ALTER TABLE produit ADD COLUMN image VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE produit ADD COLUMN categorie VARCHAR(80) DEFAULT NULL');
        $this->addSql('ALTER TABLE produit ADD COLUMN couleurs CLOB DEFAULT NULL');
        $this->addSql('ALTER TABLE produit ADD COLUMN tailles VARCHAR(120) DEFAULT NULL');
        $this->addSql('ALTER TABLE produit ADD COLUMN badges VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE produit ADD COLUMN caracteristiques CLOB DEFAULT NULL');
        $this->addSql('ALTER TABLE produit ADD COLUMN entretien CLOB DEFAULT NULL');
        $this->addSql('ALTER TABLE produit ADD COLUMN engagement CLOB DEFAULT NULL');
        $this->addSql('ALTER TABLE produit ADD COLUMN stock INTEGER DEFAULT NULL');
        $this->addSql('ALTER TABLE produit ADD COLUMN galerie CLOB DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE observation');
        $this->addSql('CREATE TEMPORARY TABLE __temp__ligne_commande AS SELECT id, quantite, prix_unitaire, commande_id, produit_id, creneau_id FROM ligne_commande');
        $this->addSql('DROP TABLE ligne_commande');
        $this->addSql('CREATE TABLE ligne_commande (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, quantite INTEGER NOT NULL, prix_unitaire INTEGER NOT NULL, commande_id INTEGER NOT NULL, produit_id INTEGER NOT NULL, creneau_id INTEGER DEFAULT NULL, CONSTRAINT FK_3170B74B82EA2E54 FOREIGN KEY (commande_id) REFERENCES commande (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_3170B74BF347EFB FOREIGN KEY (produit_id) REFERENCES produit (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_3170B74B7D0729A9 FOREIGN KEY (creneau_id) REFERENCES creneau (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO ligne_commande (id, quantite, prix_unitaire, commande_id, produit_id, creneau_id) SELECT id, quantite, prix_unitaire, commande_id, produit_id, creneau_id FROM __temp__ligne_commande');
        $this->addSql('DROP TABLE __temp__ligne_commande');
        $this->addSql('CREATE INDEX IDX_3170B74B82EA2E54 ON ligne_commande (commande_id)');
        $this->addSql('CREATE INDEX IDX_3170B74BF347EFB ON ligne_commande (produit_id)');
        $this->addSql('CREATE INDEX IDX_3170B74B7D0729A9 ON ligne_commande (creneau_id)');
        $this->addSql('CREATE TEMPORARY TABLE __temp__monde AS SELECT id, nom, slug, couleur, verbe, ordre, texte_visite, geste, consigne, lecon FROM monde');
        $this->addSql('DROP TABLE monde');
        $this->addSql('CREATE TABLE monde (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nom VARCHAR(80) NOT NULL, slug VARCHAR(40) NOT NULL, couleur VARCHAR(7) NOT NULL, verbe VARCHAR(60) NOT NULL, ordre INTEGER NOT NULL, texte_visite CLOB NOT NULL, geste VARCHAR(120) NOT NULL, consigne CLOB NOT NULL, lecon CLOB NOT NULL)');
        $this->addSql('INSERT INTO monde (id, nom, slug, couleur, verbe, ordre, texte_visite, geste, consigne, lecon) SELECT id, nom, slug, couleur, verbe, ordre, texte_visite, geste, consigne, lecon FROM __temp__monde');
        $this->addSql('DROP TABLE __temp__monde');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_BAC57EEA989D9B62 ON monde (slug)');
        $this->addSql('CREATE TEMPORARY TABLE __temp__produit AS SELECT id, nom, type, prix, description, places_par_unite, adultes_par_unite, enfants_par_unite, age_min, age_max, actif, ordre, activite_id FROM produit');
        $this->addSql('DROP TABLE produit');
        $this->addSql('CREATE TABLE produit (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nom VARCHAR(120) NOT NULL, type VARCHAR(20) NOT NULL, prix INTEGER NOT NULL, description CLOB DEFAULT NULL, places_par_unite INTEGER NOT NULL, adultes_par_unite INTEGER NOT NULL, enfants_par_unite INTEGER NOT NULL, age_min INTEGER DEFAULT NULL, age_max INTEGER DEFAULT NULL, actif BOOLEAN NOT NULL, ordre INTEGER NOT NULL, activite_id INTEGER DEFAULT NULL, CONSTRAINT FK_29A5EC279B0F88B1 FOREIGN KEY (activite_id) REFERENCES activite (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO produit (id, nom, type, prix, description, places_par_unite, adultes_par_unite, enfants_par_unite, age_min, age_max, actif, ordre, activite_id) SELECT id, nom, type, prix, description, places_par_unite, adultes_par_unite, enfants_par_unite, age_min, age_max, actif, ordre, activite_id FROM __temp__produit');
        $this->addSql('DROP TABLE __temp__produit');
        $this->addSql('CREATE INDEX IDX_29A5EC279B0F88B1 ON produit (activite_id)');
    }
}
