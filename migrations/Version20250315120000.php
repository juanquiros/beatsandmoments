<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250315120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add social network links to site settings';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE site_settings ADD instagram_url VARCHAR(255) DEFAULT NULL, ADD facebook_url VARCHAR(255) DEFAULT NULL, ADD tiktok_url VARCHAR(255) DEFAULT NULL, ADD youtube_url VARCHAR(255) DEFAULT NULL, ADD spotify_url VARCHAR(255) DEFAULT NULL, ADD x_url VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE site_settings DROP instagram_url, DROP facebook_url, DROP tiktok_url, DROP youtube_url, DROP spotify_url, DROP x_url');
    }
}
