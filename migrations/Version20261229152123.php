<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261229152123 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Primeiras tabelas: contas, calendários, pessoas, fotos, festas, envolvidos, presentes e favoritos';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE calendario (id UUID NOT NULL, fuso VARCHAR(64) NOT NULL, convite VARCHAR(43) NOT NULL, comemorativas JSON NOT NULL, nome VARCHAR(120) NOT NULL, tipo VARCHAR(20) NOT NULL, criador_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_2F19AB8C874BDB6F ON calendario (convite)');
        $this->addSql('CREATE INDEX IDX_2F19AB8C355B1972 ON calendario (criador_id)');
        $this->addSql('CREATE TABLE codigo_de_entrada (email VARCHAR(254) NOT NULL, resumo VARCHAR(255) NOT NULL, vence_em TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, erros SMALLINT NOT NULL, PRIMARY KEY (email))');
        $this->addSql('CREATE TABLE conta (id UUID NOT NULL, email VARCHAR(254) NOT NULL, criada_em TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_485A16C3E7927C74 ON conta (email)');
        $this->addSql('CREATE TABLE envolvido (id UUID NOT NULL, festejado BOOLEAN NOT NULL, festa_id UUID NOT NULL, pessoa_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_CA8A7D9B3156A033 ON envolvido (festa_id)');
        $this->addSql('CREATE INDEX IDX_CA8A7D9BDF6FA0A5 ON envolvido (pessoa_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_CA8A7D9B3156A033DF6FA0A5 ON envolvido (festa_id, pessoa_id)');
        $this->addSql('CREATE TABLE favorito (id UUID NOT NULL, concluido DATE DEFAULT NULL, desde DATE NOT NULL, conta_id UUID NOT NULL, festa_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_881067C7628EE05C ON favorito (conta_id)');
        $this->addSql('CREATE INDEX IDX_881067C73156A033 ON favorito (festa_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_881067C7628EE05C3156A033 ON favorito (conta_id, festa_id)');
        $this->addSql('CREATE TABLE festa (id UUID NOT NULL, tipo VARCHAR(20) NOT NULL, titulo VARCHAR(80) DEFAULT NULL, dia SMALLINT NOT NULL, mes SMALLINT NOT NULL, ano SMALLINT DEFAULT NULL, fim DATE DEFAULT NULL, cadastrada_em DATE NOT NULL, calendario_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_FBF949F4A7F6EA19 ON festa (calendario_id)');
        $this->addSql('CREATE INDEX IDX_FBF949F46EC83E053E153BCE ON festa (mes, dia)');
        $this->addSql('CREATE TABLE foto (id UUID NOT NULL, dados BYTEA NOT NULL, calendario_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_EADC3BE5A7F6EA19 ON foto (calendario_id)');
        $this->addSql('CREATE TABLE liberado (id UUID NOT NULL, email VARCHAR(254) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_BC192EADE7927C74 ON liberado (email)');
        $this->addSql('CREATE TABLE mensagem_do_mes (id UUID NOT NULL, mes SMALLINT NOT NULL, texto VARCHAR(280) NOT NULL, calendario_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_665ABBBBA7F6EA19 ON mensagem_do_mes (calendario_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_665ABBBBA7F6EA196EC83E05 ON mensagem_do_mes (calendario_id, mes)');
        $this->addSql('CREATE TABLE participante (id UUID NOT NULL, papel VARCHAR(20) NOT NULL, calendario_id UUID NOT NULL, conta_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_85BDC5C3A7F6EA19 ON participante (calendario_id)');
        $this->addSql('CREATE INDEX IDX_85BDC5C3628EE05C ON participante (conta_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_85BDC5C3A7F6EA19628EE05C ON participante (calendario_id, conta_id)');
        $this->addSql('CREATE TABLE pessoa (id UUID NOT NULL, destaque BOOLEAN NOT NULL, nome VARCHAR(120) NOT NULL, foto_id UUID DEFAULT NULL, calendario_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_1CDFAB827ABFA656 ON pessoa (foto_id)');
        $this->addSql('CREATE INDEX IDX_1CDFAB82A7F6EA19 ON pessoa (calendario_id)');
        $this->addSql('CREATE TABLE presente (id UUID NOT NULL, texto TEXT NOT NULL, comprado BOOLEAN NOT NULL, conta_id UUID NOT NULL, pessoa_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_6CF44333628EE05C ON presente (conta_id)');
        $this->addSql('CREATE INDEX IDX_6CF44333DF6FA0A5 ON presente (pessoa_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_6CF44333628EE05CDF6FA0A5 ON presente (conta_id, pessoa_id)');
        $this->addSql('ALTER TABLE calendario ADD CONSTRAINT FK_2F19AB8C355B1972 FOREIGN KEY (criador_id) REFERENCES conta (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE envolvido ADD CONSTRAINT FK_CA8A7D9B3156A033 FOREIGN KEY (festa_id) REFERENCES festa (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE envolvido ADD CONSTRAINT FK_CA8A7D9BDF6FA0A5 FOREIGN KEY (pessoa_id) REFERENCES pessoa (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE favorito ADD CONSTRAINT FK_881067C7628EE05C FOREIGN KEY (conta_id) REFERENCES conta (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE favorito ADD CONSTRAINT FK_881067C73156A033 FOREIGN KEY (festa_id) REFERENCES festa (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE festa ADD CONSTRAINT FK_FBF949F4A7F6EA19 FOREIGN KEY (calendario_id) REFERENCES calendario (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE foto ADD CONSTRAINT FK_EADC3BE5A7F6EA19 FOREIGN KEY (calendario_id) REFERENCES calendario (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE mensagem_do_mes ADD CONSTRAINT FK_665ABBBBA7F6EA19 FOREIGN KEY (calendario_id) REFERENCES calendario (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE participante ADD CONSTRAINT FK_85BDC5C3A7F6EA19 FOREIGN KEY (calendario_id) REFERENCES calendario (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE participante ADD CONSTRAINT FK_85BDC5C3628EE05C FOREIGN KEY (conta_id) REFERENCES conta (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE pessoa ADD CONSTRAINT FK_1CDFAB827ABFA656 FOREIGN KEY (foto_id) REFERENCES foto (id) ON DELETE SET NULL NOT DEFERRABLE');
        $this->addSql('ALTER TABLE pessoa ADD CONSTRAINT FK_1CDFAB82A7F6EA19 FOREIGN KEY (calendario_id) REFERENCES calendario (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE presente ADD CONSTRAINT FK_6CF44333628EE05C FOREIGN KEY (conta_id) REFERENCES conta (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE presente ADD CONSTRAINT FK_6CF44333DF6FA0A5 FOREIGN KEY (pessoa_id) REFERENCES pessoa (id) ON DELETE CASCADE NOT DEFERRABLE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE calendario DROP CONSTRAINT FK_2F19AB8C355B1972');
        $this->addSql('ALTER TABLE envolvido DROP CONSTRAINT FK_CA8A7D9B3156A033');
        $this->addSql('ALTER TABLE envolvido DROP CONSTRAINT FK_CA8A7D9BDF6FA0A5');
        $this->addSql('ALTER TABLE favorito DROP CONSTRAINT FK_881067C7628EE05C');
        $this->addSql('ALTER TABLE favorito DROP CONSTRAINT FK_881067C73156A033');
        $this->addSql('ALTER TABLE festa DROP CONSTRAINT FK_FBF949F4A7F6EA19');
        $this->addSql('ALTER TABLE foto DROP CONSTRAINT FK_EADC3BE5A7F6EA19');
        $this->addSql('ALTER TABLE mensagem_do_mes DROP CONSTRAINT FK_665ABBBBA7F6EA19');
        $this->addSql('ALTER TABLE participante DROP CONSTRAINT FK_85BDC5C3A7F6EA19');
        $this->addSql('ALTER TABLE participante DROP CONSTRAINT FK_85BDC5C3628EE05C');
        $this->addSql('ALTER TABLE pessoa DROP CONSTRAINT FK_1CDFAB827ABFA656');
        $this->addSql('ALTER TABLE pessoa DROP CONSTRAINT FK_1CDFAB82A7F6EA19');
        $this->addSql('ALTER TABLE presente DROP CONSTRAINT FK_6CF44333628EE05C');
        $this->addSql('ALTER TABLE presente DROP CONSTRAINT FK_6CF44333DF6FA0A5');
        $this->addSql('DROP TABLE calendario');
        $this->addSql('DROP TABLE codigo_de_entrada');
        $this->addSql('DROP TABLE conta');
        $this->addSql('DROP TABLE envolvido');
        $this->addSql('DROP TABLE favorito');
        $this->addSql('DROP TABLE festa');
        $this->addSql('DROP TABLE foto');
        $this->addSql('DROP TABLE liberado');
        $this->addSql('DROP TABLE mensagem_do_mes');
        $this->addSql('DROP TABLE participante');
        $this->addSql('DROP TABLE pessoa');
        $this->addSql('DROP TABLE presente');
    }
}
