<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250322120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add privacy policy and terms of service to site settings';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE site_settings ADD privacy_policy LONGTEXT DEFAULT NULL, ADD terms_of_service LONGTEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE site_settings DROP privacy_policy, DROP terms_of_service');
    }
}
