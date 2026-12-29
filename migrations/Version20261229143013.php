<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261229143013 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Primeiras tabelas: contas, calendários, pessoas, festas e avisos';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE aparelho (id UUID NOT NULL, endereco VARCHAR(700) NOT NULL, chave VARCHAR(100) NOT NULL, segredo VARCHAR(40) NOT NULL, conta_id UUID DEFAULT NULL, calendario_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_E8AD6824628EE05C ON aparelho (conta_id)');
        $this->addSql('CREATE INDEX IDX_E8AD6824A7F6EA19 ON aparelho (calendario_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_E8AD6824A7F6EA19F8E0D60E ON aparelho (calendario_id, endereco)');
        $this->addSql('CREATE TABLE aviso_enviado (id UUID NOT NULL, enviado_em TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, tipo VARCHAR(20) NOT NULL, ano SMALLINT NOT NULL, festa_id UUID NOT NULL, aparelho_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_60188B873156A033 ON aviso_enviado (festa_id)');
        $this->addSql('CREATE INDEX IDX_60188B875C46151E ON aviso_enviado (aparelho_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_60188B873156A0335C46151E702D1D47902742E5 ON aviso_enviado (festa_id, aparelho_id, tipo, ano)');
        $this->addSql('CREATE TABLE calendario (id UUID NOT NULL, tema VARCHAR(40) NOT NULL, fuso VARCHAR(64) NOT NULL, convite VARCHAR(43) NOT NULL, comemorativas JSON NOT NULL, nome VARCHAR(120) NOT NULL, tipo VARCHAR(20) NOT NULL, dono_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_2F19AB8C874BDB6F ON calendario (convite)');
        $this->addSql('CREATE INDEX IDX_2F19AB8CC770385C ON calendario (dono_id)');
        $this->addSql('CREATE TABLE conta (id UUID NOT NULL, email VARCHAR(254) NOT NULL, usa_google BOOLEAN NOT NULL, criada_em TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, nome VARCHAR(120) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_485A16C3E7927C74 ON conta (email)');
        $this->addSql('CREATE TABLE festa (id UUID NOT NULL, dia SMALLINT NOT NULL, mes SMALLINT NOT NULL, ano SMALLINT DEFAULT NULL, tipo VARCHAR(20) NOT NULL, titulo VARCHAR(60) DEFAULT NULL, calendario_id UUID NOT NULL, pessoa_id UUID NOT NULL, par_id UUID DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_FBF949F4A7F6EA19 ON festa (calendario_id)');
        $this->addSql('CREATE INDEX IDX_FBF949F4DF6FA0A5 ON festa (pessoa_id)');
        $this->addSql('CREATE INDEX IDX_FBF949F4468486AA ON festa (par_id)');
        $this->addSql('CREATE INDEX IDX_FBF949F46EC83E053E153BCE ON festa (mes, dia)');
        $this->addSql('CREATE TABLE liberado (id UUID NOT NULL, email VARCHAR(254) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_BC192EADE7927C74 ON liberado (email)');
        $this->addSql('CREATE TABLE mensagem_do_mes (id UUID NOT NULL, mes SMALLINT NOT NULL, texto VARCHAR(280) NOT NULL, calendario_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_665ABBBBA7F6EA19 ON mensagem_do_mes (calendario_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_665ABBBBA7F6EA196EC83E05 ON mensagem_do_mes (calendario_id, mes)');
        $this->addSql('CREATE TABLE participante (id UUID NOT NULL, papel VARCHAR(20) NOT NULL, calendario_id UUID NOT NULL, conta_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_85BDC5C3A7F6EA19 ON participante (calendario_id)');
        $this->addSql('CREATE INDEX IDX_85BDC5C3628EE05C ON participante (conta_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_85BDC5C3A7F6EA19628EE05C ON participante (calendario_id, conta_id)');
        $this->addSql('CREATE TABLE pessoa (id UUID NOT NULL, foto VARCHAR(80) DEFAULT NULL, destaque BOOLEAN NOT NULL, nome VARCHAR(120) NOT NULL, calendario_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_1CDFAB82A7F6EA19 ON pessoa (calendario_id)');
        $this->addSql('ALTER TABLE aparelho ADD CONSTRAINT FK_E8AD6824628EE05C FOREIGN KEY (conta_id) REFERENCES conta (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE aparelho ADD CONSTRAINT FK_E8AD6824A7F6EA19 FOREIGN KEY (calendario_id) REFERENCES calendario (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE aviso_enviado ADD CONSTRAINT FK_60188B873156A033 FOREIGN KEY (festa_id) REFERENCES festa (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE aviso_enviado ADD CONSTRAINT FK_60188B875C46151E FOREIGN KEY (aparelho_id) REFERENCES aparelho (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE calendario ADD CONSTRAINT FK_2F19AB8CC770385C FOREIGN KEY (dono_id) REFERENCES conta (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE festa ADD CONSTRAINT FK_FBF949F4A7F6EA19 FOREIGN KEY (calendario_id) REFERENCES calendario (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE festa ADD CONSTRAINT FK_FBF949F4DF6FA0A5 FOREIGN KEY (pessoa_id) REFERENCES pessoa (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE festa ADD CONSTRAINT FK_FBF949F4468486AA FOREIGN KEY (par_id) REFERENCES pessoa (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE mensagem_do_mes ADD CONSTRAINT FK_665ABBBBA7F6EA19 FOREIGN KEY (calendario_id) REFERENCES calendario (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE participante ADD CONSTRAINT FK_85BDC5C3A7F6EA19 FOREIGN KEY (calendario_id) REFERENCES calendario (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE participante ADD CONSTRAINT FK_85BDC5C3628EE05C FOREIGN KEY (conta_id) REFERENCES conta (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE pessoa ADD CONSTRAINT FK_1CDFAB82A7F6EA19 FOREIGN KEY (calendario_id) REFERENCES calendario (id) ON DELETE CASCADE NOT DEFERRABLE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE aparelho DROP CONSTRAINT FK_E8AD6824628EE05C');
        $this->addSql('ALTER TABLE aparelho DROP CONSTRAINT FK_E8AD6824A7F6EA19');
        $this->addSql('ALTER TABLE aviso_enviado DROP CONSTRAINT FK_60188B873156A033');
        $this->addSql('ALTER TABLE aviso_enviado DROP CONSTRAINT FK_60188B875C46151E');
        $this->addSql('ALTER TABLE calendario DROP CONSTRAINT FK_2F19AB8CC770385C');
        $this->addSql('ALTER TABLE festa DROP CONSTRAINT FK_FBF949F4A7F6EA19');
        $this->addSql('ALTER TABLE festa DROP CONSTRAINT FK_FBF949F4DF6FA0A5');
        $this->addSql('ALTER TABLE festa DROP CONSTRAINT FK_FBF949F4468486AA');
        $this->addSql('ALTER TABLE mensagem_do_mes DROP CONSTRAINT FK_665ABBBBA7F6EA19');
        $this->addSql('ALTER TABLE participante DROP CONSTRAINT FK_85BDC5C3A7F6EA19');
        $this->addSql('ALTER TABLE participante DROP CONSTRAINT FK_85BDC5C3628EE05C');
        $this->addSql('ALTER TABLE pessoa DROP CONSTRAINT FK_1CDFAB82A7F6EA19');
        $this->addSql('DROP TABLE aparelho');
        $this->addSql('DROP TABLE aviso_enviado');
        $this->addSql('DROP TABLE calendario');
        $this->addSql('DROP TABLE conta');
        $this->addSql('DROP TABLE festa');
        $this->addSql('DROP TABLE liberado');
        $this->addSql('DROP TABLE mensagem_do_mes');
        $this->addSql('DROP TABLE participante');
        $this->addSql('DROP TABLE pessoa');
    }
}
