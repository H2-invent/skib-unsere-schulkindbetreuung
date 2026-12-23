<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261223141747 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'add discounts to stammdaten and a familienpass setting to stadt';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE stammdaten ADD discounts JSON DEFAULT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE stadt ADD settings_familienpass TINYINT(1) DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE stammdaten DROP discounts');
        $this->addSql('ALTER TABLE stadt DROP settings_familienpass');
    }
}
