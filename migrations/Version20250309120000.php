<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250309120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add hero video url and dynamic sections for landing page';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE site_settings ADD hero_video_url VARCHAR(255) DEFAULT NULL');

        $this->addSql('CREATE TABLE dynamic_section (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(180) NOT NULL, description LONGTEXT NOT NULL, image_path VARCHAR(255) DEFAULT NULL, position INT NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE dynamic_section');
        $this->addSql('ALTER TABLE site_settings DROP hero_video_url');
    }
}
