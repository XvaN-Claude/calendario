<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261229221915 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Convite pessoal, lista de desejos e festa escondida';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE desejo (id UUID NOT NULL, nome VARCHAR(160) NOT NULL, link TEXT DEFAULT NULL, preco INT DEFAULT NULL, preco_em DATE DEFAULT NULL, foto_id UUID DEFAULT NULL, comprador_id UUID DEFAULT NULL, festa_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_6FCED8F7ABFA656 ON desejo (foto_id)');
        $this->addSql('CREATE INDEX IDX_6FCED8F200A5E25 ON desejo (comprador_id)');
        $this->addSql('CREATE INDEX IDX_6FCED8F3156A033 ON desejo (festa_id)');
        $this->addSql('ALTER TABLE desejo ADD CONSTRAINT FK_6FCED8F7ABFA656 FOREIGN KEY (foto_id) REFERENCES foto (id) ON DELETE SET NULL NOT DEFERRABLE');
        $this->addSql('ALTER TABLE desejo ADD CONSTRAINT FK_6FCED8F200A5E25 FOREIGN KEY (comprador_id) REFERENCES conta (id) ON DELETE SET NULL NOT DEFERRABLE');
        $this->addSql('ALTER TABLE desejo ADD CONSTRAINT FK_6FCED8F3156A033 FOREIGN KEY (festa_id) REFERENCES festa (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE festa ADD escondida BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('ALTER TABLE pessoa ADD convite VARCHAR(43) DEFAULT NULL');
        $this->addSql('ALTER TABLE pessoa ADD convite_de_dono BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('ALTER TABLE pessoa ADD conta_id UUID DEFAULT NULL');
        $this->addSql('ALTER TABLE pessoa ADD CONSTRAINT FK_1CDFAB82628EE05C FOREIGN KEY (conta_id) REFERENCES conta (id) ON DELETE SET NULL NOT DEFERRABLE');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1CDFAB82874BDB6F ON pessoa (convite)');
        $this->addSql('CREATE INDEX IDX_1CDFAB82628EE05C ON pessoa (conta_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1CDFAB82A7F6EA19628EE05C ON pessoa (calendario_id, conta_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE desejo DROP CONSTRAINT FK_6FCED8F7ABFA656');
        $this->addSql('ALTER TABLE desejo DROP CONSTRAINT FK_6FCED8F200A5E25');
        $this->addSql('ALTER TABLE desejo DROP CONSTRAINT FK_6FCED8F3156A033');
        $this->addSql('DROP TABLE desejo');
        $this->addSql('ALTER TABLE festa DROP escondida');
        $this->addSql('ALTER TABLE pessoa DROP CONSTRAINT FK_1CDFAB82628EE05C');
        $this->addSql('DROP INDEX UNIQ_1CDFAB82874BDB6F');
        $this->addSql('DROP INDEX IDX_1CDFAB82628EE05C');
        $this->addSql('DROP INDEX UNIQ_1CDFAB82A7F6EA19628EE05C');
        $this->addSql('ALTER TABLE pessoa DROP convite');
        $this->addSql('ALTER TABLE pessoa DROP convite_de_dono');
        $this->addSql('ALTER TABLE pessoa DROP conta_id');
    }
}
