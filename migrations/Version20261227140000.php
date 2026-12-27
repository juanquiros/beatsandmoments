<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261227140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Foto y enlace en los servicios, enlace en los eventos, marca y dirección en la configuración.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE service_item ADD image_path VARCHAR(255) DEFAULT NULL, ADD url VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE event_highlight ADD url VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE site_settings ADD brand VARCHAR(120) DEFAULT NULL, ADD tagline VARCHAR(120) DEFAULT NULL, ADD address VARCHAR(180) DEFAULT NULL, ADD neighborhood VARCHAR(120) DEFAULT NULL, ADD opening_hours VARCHAR(120) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE service_item DROP image_path, DROP url');
        $this->addSql('ALTER TABLE event_highlight DROP url');
        $this->addSql('ALTER TABLE site_settings DROP brand, DROP tagline, DROP address, DROP neighborhood, DROP opening_hours');
    }
}
