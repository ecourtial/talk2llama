<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260408183545 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE annotation (id INT AUTO_INCREMENT NOT NULL, target_type VARCHAR(255) NOT NULL, selected_text LONGTEXT NOT NULL, comment LONGTEXT NOT NULL, start_offset INT NOT NULL, end_offset INT NOT NULL, created_at DATETIME NOT NULL, exchange_request_id INT NOT NULL, INDEX IDX_2E443EF2E5A8062 (exchange_request_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE conversation (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, last_talk_at DATETIME DEFAULT NULL, status VARCHAR(255) NOT NULL, model_id INT NOT NULL, INDEX IDX_8A8E26E97975B7E7 (model_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE exchange_request (id INT AUTO_INCREMENT NOT NULL, prompt LONGTEXT NOT NULL, response LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, answered_at DATETIME DEFAULT NULL, generation_time_seconds INT DEFAULT NULL, error_message LONGTEXT DEFAULT NULL, conversation_id INT NOT NULL, INDEX IDX_7C5D591E9AC0396 (conversation_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ollama_model (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(100) NOT NULL, label VARCHAR(100) NOT NULL, enabled TINYINT NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_715E8D2D77153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE annotation ADD CONSTRAINT FK_2E443EF2E5A8062 FOREIGN KEY (exchange_request_id) REFERENCES exchange_request (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE conversation ADD CONSTRAINT FK_8A8E26E97975B7E7 FOREIGN KEY (model_id) REFERENCES ollama_model (id)');
        $this->addSql('ALTER TABLE exchange_request ADD CONSTRAINT FK_7C5D591E9AC0396 FOREIGN KEY (conversation_id) REFERENCES conversation (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE annotation DROP FOREIGN KEY FK_2E443EF2E5A8062');
        $this->addSql('ALTER TABLE conversation DROP FOREIGN KEY FK_8A8E26E97975B7E7');
        $this->addSql('ALTER TABLE exchange_request DROP FOREIGN KEY FK_7C5D591E9AC0396');
        $this->addSql('DROP TABLE annotation');
        $this->addSql('DROP TABLE conversation');
        $this->addSql('DROP TABLE exchange_request');
        $this->addSql('DROP TABLE ollama_model');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
