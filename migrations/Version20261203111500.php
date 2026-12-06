<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Migrations;

use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261203111500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add configurable classifieds topics while preserving uncategorized listings.';
    }

    public function up(Schema $schema): void
    {
        if (!$this->platform instanceof SQLitePlatform) {
            return; // Other databases get this schema from the baseline migration.
        }
        $topics = $schema->createTable('plugin_classifieds_topics');
        $topics->addColumn('slug', Types::STRING, ['length' => 80]);
        $topics->addColumn('label', Types::STRING, ['length' => 80]);
        $topics->addColumn('description', Types::STRING, ['length' => 320]);
        $topics->addColumn('active', Types::BOOLEAN);
        $topics->addColumn('fields', Types::JSON);
        $topics->addColumn('version', Types::INTEGER, ['default' => 1]);
        $topics->setPrimaryKey(['slug']);

        $listings = $schema->getTable('plugin_classifieds_listings');
        $listings->addColumn('topic_slug', Types::STRING, ['length' => 80, 'notnull' => false]);
        $listings->addColumn('topic_values', Types::JSON, ['notnull' => false]);
        $listings->addIndex(['topic_slug'], 'classifieds_topic');
        $listings->addForeignKeyConstraint('plugin_classifieds_topics', ['topic_slug'], ['slug']);
    }

    public function down(Schema $schema): void
    {
        if (!$this->platform instanceof SQLitePlatform) {
            return; // Other databases get this schema from the baseline migration.
        }
        $listings = $schema->getTable('plugin_classifieds_listings');
        foreach ($listings->getForeignKeys() as $foreignKey) {
            if (['topic_slug'] === $foreignKey->getLocalColumns()) {
                $listings->removeForeignKey($foreignKey->getName());
            }
        }
        $listings->dropIndex('classifieds_topic');
        $listings->dropColumn('topic_values');
        $listings->dropColumn('topic_slug');
        $schema->dropTable('plugin_classifieds_topics');
    }
}
