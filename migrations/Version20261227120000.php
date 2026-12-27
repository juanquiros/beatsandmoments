<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261227120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Unifica el esquema, registra si el aviso por correo salió, quita el WhatsApp de ejemplo y anula enlaces de recuperación viejos';
    }

    public function up(Schema $schema): void
    {
        // IF NOT EXISTS y CHANGE: la base del servidor anterior se creó sin migraciones y difiere en estos detalles
        $this->addSql('CREATE TABLE IF NOT EXISTS messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE INDEX IF NOT EXISTS IDX_4372D0C2B090D59 ON visit (visited_at)');
        $this->addSql('CREATE INDEX IF NOT EXISTS IDX_4372D0C25F8A7F73 ON visit (source)');
        $this->addSql('ALTER TABLE contact_message CHANGE created_at created_at DATETIME NOT NULL');
        $this->addSql('ALTER TABLE site_settings CHANGE outlook_expires_at outlook_expires_at DATETIME DEFAULT NULL');

        // NULL = mensaje anterior a este cambio, no se sabe si el correo salió
        $this->addSql('ALTER TABLE contact_message ADD email_sent TINYINT(1) DEFAULT NULL');
        $this->addSql("UPDATE site_settings SET whatsapp_number = NULL WHERE whatsapp_number = '5491112345678'");
        // Los tokens ahora se guardan como hash: los que estaban en texto plano dejan de servir
        $this->addSql('UPDATE users SET reset_token = NULL, reset_requested_at = NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE contact_message DROP email_sent');
    }
}
