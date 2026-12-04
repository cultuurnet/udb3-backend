<?php

declare(strict_types=1);

namespace CultuurNet\UDB3\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204100000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $table = $schema->createTable('boa_capacities');

        $table->addColumn('event_id', Types::GUID)
            ->setLength(36)
            ->setNotnull(true);

        $table->addColumn('capacity_type', Types::STRING)
            ->setLength(20)
            ->setNotnull(true);

        $table->addColumn('maximum', Types::INTEGER)
            ->setNotnull(false)
            ->setDefault(null);

        $table->setPrimaryKey(['event_id']);
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('boa_capacities');
    }
}
