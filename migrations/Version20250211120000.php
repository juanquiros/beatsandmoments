<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250211120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create users and visit tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE users (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, reset_token VARCHAR(255) DEFAULT NULL, reset_requested_at DATETIME DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1483A5E9E7927C74 ON users (email)');

        $this->addSql('CREATE TABLE visit (id INT AUTO_INCREMENT NOT NULL, source VARCHAR(190) NOT NULL, visited_at DATETIME NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE INDEX IDX_4372D0C2B090D59 ON visit (visited_at)');
        $this->addSql('CREATE INDEX IDX_4372D0C25F8A7F73 ON visit (source)');

        // El administrador se crea con: php bin/console app:create-admin
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE visit');
        $this->addSql('DROP TABLE users');
    }
}
