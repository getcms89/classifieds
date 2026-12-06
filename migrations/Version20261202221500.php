<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Migrations;

use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202221500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the moderated classifieds listings table.';
    }

    public function up(Schema $schema): void
    {
        if (!$this->platform instanceof SQLitePlatform) {
            return; // Other databases get this schema from the baseline migration.
        }
        $table = $schema->createTable('plugin_classifieds_listings');
        $table->addColumn('id', Types::STRING, ['length' => 32]);
        $table->addColumn('owner_id', Types::STRING, ['length' => 32]);
        $table->addColumn('category', Types::STRING, ['length' => 20]);
        $table->addColumn('currency', Types::STRING, ['length' => 3]);
        $table->addColumn('status', Types::STRING, ['length' => 20]);
        $table->addColumn('title', Types::STRING, ['length' => 120]);
        $table->addColumn('description', Types::TEXT);
        $table->addColumn('author', Types::STRING, ['length' => 60]);
        $table->addColumn('details', Types::JSON);
        $table->addColumn('photos', Types::JSON);
        $table->addColumn('submitted_at', Types::DATETIME_IMMUTABLE);
        $table->addColumn('published_at', Types::DATETIME_IMMUTABLE, ['notnull' => false]);
        $table->addColumn('expires_at', Types::DATETIME_IMMUTABLE, ['notnull' => false]);
        $table->addColumn('version', Types::INTEGER, ['default' => 1]);
        $table->setPrimaryKey(['id']);
        $table->addIndex(['status', 'published_at', 'expires_at'], 'classifieds_status_dates');
        $table->addIndex(['owner_id', 'submitted_at'], 'classifieds_owner_date');
    }

    public function down(Schema $schema): void
    {
        if (!$this->platform instanceof SQLitePlatform) {
            return; // Other databases get this schema from the baseline migration.
        }
        $schema->dropTable('plugin_classifieds_listings');
    }
}
