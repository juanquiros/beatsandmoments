<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250301120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Restaura campos OAuth de Outlook y elimina configuración SMTP manual';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE site_settings ADD outlook_access_token LONGTEXT DEFAULT NULL, ADD outlook_refresh_token LONGTEXT DEFAULT NULL, ADD outlook_expires_at DATETIME DEFAULT NULL COMMENT "(DC2Type:datetime_immutable)", DROP outlook_host, DROP outlook_port, DROP outlook_username, DROP outlook_password, DROP outlook_encryption');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE site_settings ADD outlook_host VARCHAR(255) DEFAULT NULL, ADD outlook_port INT DEFAULT NULL, ADD outlook_username VARCHAR(255) DEFAULT NULL, ADD outlook_password VARCHAR(255) DEFAULT NULL, ADD outlook_encryption VARCHAR(20) DEFAULT NULL, DROP outlook_access_token, DROP outlook_refresh_token, DROP outlook_expires_at');
    }
}
