<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250220120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add Outlook OAuth2 fields to site settings.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE site_settings ADD outlook_email VARCHAR(255) DEFAULT NULL, ADD outlook_access_token LONGTEXT DEFAULT NULL, ADD outlook_refresh_token LONGTEXT DEFAULT NULL, ADD outlook_expires_at DATETIME DEFAULT NULL COMMENT "(DC2Type:datetime_immutable)"');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE site_settings DROP outlook_email, DROP outlook_access_token, DROP outlook_refresh_token, DROP outlook_expires_at');
    }
}
