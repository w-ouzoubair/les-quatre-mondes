<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261216152354 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE monde ADD COLUMN mascotte_image VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE monde ADD COLUMN mascotte_nom VARCHAR(80) DEFAULT NULL');
        $this->addSql('ALTER TABLE monde ADD COLUMN mascotte_invitation VARCHAR(120) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TEMPORARY TABLE __temp__monde AS SELECT id, nom, slug, couleur, verbe, ordre, texte_visite, geste, consigne, lecon, photo, photo_secondaire, nom_enfant, accroche, infos_pratiques, fait_etonnant, tampon, nom_visite, etiquette, photo_carte, bulle, bouton_bulle, secret_mascotte, etapes_mission FROM monde');
        $this->addSql('DROP TABLE monde');
        $this->addSql('CREATE TABLE monde (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nom VARCHAR(80) NOT NULL, slug VARCHAR(40) NOT NULL, couleur VARCHAR(7) NOT NULL, verbe VARCHAR(60) NOT NULL, ordre INTEGER NOT NULL, texte_visite CLOB NOT NULL, geste VARCHAR(120) NOT NULL, consigne CLOB NOT NULL, lecon CLOB NOT NULL, photo VARCHAR(255) DEFAULT NULL, photo_secondaire VARCHAR(255) DEFAULT NULL, nom_enfant VARCHAR(80) DEFAULT NULL, accroche CLOB DEFAULT NULL, infos_pratiques CLOB DEFAULT NULL, fait_etonnant VARCHAR(255) DEFAULT NULL, tampon VARCHAR(40) DEFAULT NULL, nom_visite VARCHAR(80) DEFAULT NULL, etiquette VARCHAR(40) DEFAULT NULL, photo_carte VARCHAR(255) DEFAULT NULL, bulle VARCHAR(60) DEFAULT NULL, bouton_bulle VARCHAR(60) DEFAULT NULL, secret_mascotte CLOB DEFAULT NULL, etapes_mission CLOB DEFAULT NULL)');
        $this->addSql('INSERT INTO monde (id, nom, slug, couleur, verbe, ordre, texte_visite, geste, consigne, lecon, photo, photo_secondaire, nom_enfant, accroche, infos_pratiques, fait_etonnant, tampon, nom_visite, etiquette, photo_carte, bulle, bouton_bulle, secret_mascotte, etapes_mission) SELECT id, nom, slug, couleur, verbe, ordre, texte_visite, geste, consigne, lecon, photo, photo_secondaire, nom_enfant, accroche, infos_pratiques, fait_etonnant, tampon, nom_visite, etiquette, photo_carte, bulle, bouton_bulle, secret_mascotte, etapes_mission FROM __temp__monde');
        $this->addSql('DROP TABLE __temp__monde');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_BAC57EEA989D9B62 ON monde (slug)');
    }
}
