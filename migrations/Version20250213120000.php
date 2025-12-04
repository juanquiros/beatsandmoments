<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250213120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create site settings table and seed defaults';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE site_settings (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) DEFAULT NULL, meta_description LONGTEXT DEFAULT NULL, meta_image_path VARCHAR(255) DEFAULT NULL, logo_path VARCHAR(255) DEFAULT NULL, favicon_path VARCHAR(255) DEFAULT NULL, whatsapp_number VARCHAR(50) DEFAULT NULL, whatsapp_message LONGTEXT DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql("INSERT INTO site_settings (title, meta_description, meta_image_path, logo_path, favicon_path, whatsapp_number, whatsapp_message) VALUES ('Beats and Moments | DJ y sonido para eventos', 'Beats and Moments ofrece DJ sets, sonido profesional e iluminación para eventos en Buenos Aires.', NULL, NULL, NULL, '5491112345678', 'Hola! Quisiera más info sobre Beats and Moments.')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE site_settings');
    }
}
