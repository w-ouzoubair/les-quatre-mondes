<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261212140514 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE activite (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, type VARCHAR(20) NOT NULL, description CLOB DEFAULT NULL, capacite_par_defaut INTEGER NOT NULL, max_enfants_par_defaut INTEGER DEFAULT NULL, age_minimum INTEGER DEFAULT NULL, enfants_par_adulte INTEGER DEFAULT NULL, max_personnes_par_reservation INTEGER DEFAULT NULL, fermeture_heures_avant INTEGER NOT NULL, conditions CLOB DEFAULT NULL, monde_id INTEGER DEFAULT NULL, CONSTRAINT FK_B87555159886F2BB FOREIGN KEY (monde_id) REFERENCES monde (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_B87555159886F2BB ON activite (monde_id)');
        $this->addSql('CREATE TABLE animal (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nom VARCHAR(80) NOT NULL, texte_visite CLOB NOT NULL, texte_explorateur CLOB NOT NULL, nourrissage VARCHAR(80) DEFAULT NULL, visible_en_interieur BOOLEAN NOT NULL, emoji VARCHAR(16) NOT NULL, couleur VARCHAR(7) NOT NULL, photo VARCHAR(255) DEFAULT NULL, son VARCHAR(255) DEFAULT NULL, cri VARCHAR(80) DEFAULT NULL, continent VARCHAR(20) DEFAULT NULL, histoire CLOB DEFAULT NULL, dans_le_memory BOOLEAN NOT NULL, feminin BOOLEAN NOT NULL, code_carte VARCHAR(20) DEFAULT NULL, points_de_vie INTEGER DEFAULT NULL, gabarit VARCHAR(60) DEFAULT NULL, pays VARCHAR(80) DEFAULT NULL, mange VARCHAR(80) DEFAULT NULL, pouvoir VARCHAR(60) DEFAULT NULL, force_pouvoir INTEGER DEFAULT NULL, pouvoir_description VARCHAR(120) DEFAULT NULL, faiblesse VARCHAR(80) DEFAULT NULL, rarete INTEGER NOT NULL, monde_id INTEGER NOT NULL, CONSTRAINT FK_6AAB231F9886F2BB FOREIGN KEY (monde_id) REFERENCES monde (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_6AAB231F5681E6B1 ON animal (code_carte)');
        $this->addSql('CREATE INDEX IDX_6AAB231F9886F2BB ON animal (monde_id)');
        $this->addSql('CREATE TABLE commande (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, numero VARCHAR(30) NOT NULL, statut VARCHAR(20) NOT NULL, cree_le DATETIME NOT NULL, payee_le DATETIME DEFAULT NULL, total INTEGER NOT NULL, client_id INTEGER NOT NULL, CONSTRAINT FK_6EEAA67D19EB6921 FOREIGN KEY (client_id) REFERENCES "user" (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_6EEAA67DF55AE19E ON commande (numero)');
        $this->addSql('CREATE INDEX IDX_6EEAA67D19EB6921 ON commande (client_id)');
        $this->addSql('CREATE TABLE creneau (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, libelle VARCHAR(40) NOT NULL, debut DATETIME NOT NULL, fin DATETIME NOT NULL, capacite INTEGER NOT NULL, places_reservees INTEGER NOT NULL, max_enfants INTEGER DEFAULT NULL, enfants_reserves INTEGER NOT NULL, ouvert BOOLEAN NOT NULL, activite_id INTEGER NOT NULL, CONSTRAINT FK_F9668B5F9B0F88B1 FOREIGN KEY (activite_id) REFERENCES activite (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_F9668B5FE81B0679 ON creneau (debut)');
        $this->addSql('CREATE INDEX IDX_F9668B5F9B0F88B1 ON creneau (activite_id)');
        $this->addSql('CREATE TABLE ligne_commande (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, quantite INTEGER NOT NULL, prix_unitaire INTEGER NOT NULL, commande_id INTEGER NOT NULL, produit_id INTEGER NOT NULL, creneau_id INTEGER DEFAULT NULL, CONSTRAINT FK_3170B74B82EA2E54 FOREIGN KEY (commande_id) REFERENCES commande (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_3170B74BF347EFB FOREIGN KEY (produit_id) REFERENCES produit (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_3170B74B7D0729A9 FOREIGN KEY (creneau_id) REFERENCES creneau (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_3170B74B82EA2E54 ON ligne_commande (commande_id)');
        $this->addSql('CREATE INDEX IDX_3170B74BF347EFB ON ligne_commande (produit_id)');
        $this->addSql('CREATE INDEX IDX_3170B74B7D0729A9 ON ligne_commande (creneau_id)');
        $this->addSql('CREATE TABLE monde (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nom VARCHAR(80) NOT NULL, slug VARCHAR(40) NOT NULL, couleur VARCHAR(7) NOT NULL, verbe VARCHAR(60) NOT NULL, ordre INTEGER NOT NULL, texte_visite CLOB NOT NULL, geste VARCHAR(120) NOT NULL, consigne CLOB NOT NULL, lecon CLOB NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_BAC57EEA989D9B62 ON monde (slug)');
        $this->addSql('CREATE TABLE produit (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nom VARCHAR(120) NOT NULL, type VARCHAR(20) NOT NULL, prix INTEGER NOT NULL, description CLOB DEFAULT NULL, places_par_unite INTEGER NOT NULL, adultes_par_unite INTEGER NOT NULL, enfants_par_unite INTEGER NOT NULL, age_min INTEGER DEFAULT NULL, age_max INTEGER DEFAULT NULL, actif BOOLEAN NOT NULL, ordre INTEGER NOT NULL, activite_id INTEGER DEFAULT NULL, CONSTRAINT FK_29A5EC279B0F88B1 FOREIGN KEY (activite_id) REFERENCES activite (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_29A5EC279B0F88B1 ON produit (activite_id)');
        $this->addSql('CREATE TABLE "user" (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, email VARCHAR(180) NOT NULL, prenom VARCHAR(80) NOT NULL, roles CLOB NOT NULL, password VARCHAR(255) NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8D93D649E7927C74 ON "user" (email)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE activite');
        $this->addSql('DROP TABLE animal');
        $this->addSql('DROP TABLE commande');
        $this->addSql('DROP TABLE creneau');
        $this->addSql('DROP TABLE ligne_commande');
        $this->addSql('DROP TABLE monde');
        $this->addSql('DROP TABLE produit');
        $this->addSql('DROP TABLE "user"');
    }
}
