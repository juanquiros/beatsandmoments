<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250215120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add hero overlay image and content tables for services, testimonials, and events';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE site_settings ADD overlay_image_path VARCHAR(255) DEFAULT NULL');

        $this->addSql('CREATE TABLE service_item (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, description LONGTEXT NOT NULL, icon VARCHAR(12) NOT NULL, position INT DEFAULT 0 NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE testimonial (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, quote LONGTEXT NOT NULL, position INT DEFAULT 0 NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE event_highlight (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, detail LONGTEXT NOT NULL, location VARCHAR(255) DEFAULT NULL, position INT DEFAULT 0 NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE service_item');
        $this->addSql('DROP TABLE testimonial');
        $this->addSql('DROP TABLE event_highlight');
        $this->addSql('ALTER TABLE site_settings DROP overlay_image_path');
    }
}
