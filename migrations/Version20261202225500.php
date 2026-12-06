<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Migrations;

use Cms89\Classifieds\Domain\SearchText;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202225500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add accent-insensitive search text for classifieds.';
    }

    public function up(Schema $schema): void
    {
        if (!$this->platform instanceof SQLitePlatform) {
            return; // Other databases get this schema from the baseline migration.
        }
        $schema->getTable('plugin_classifieds_listings')->addColumn('search_text', Types::TEXT, ['default' => '']);
    }

    public function postUp(Schema $schema): void
    {
        if (!$this->platform instanceof SQLitePlatform) {
            return; // Other databases get this schema from the baseline migration.
        }
        $listings = $this->connection->createQueryBuilder()
            ->select('id', 'title', 'description')->from('plugin_classifieds_listings');
        foreach ($listings->executeQuery()->iterateAssociative() as $row) {
            $this->connection->update('plugin_classifieds_listings', [
                'search_text' => SearchText::fold($row['title'].' '.$row['description']),
            ], ['id' => $row['id']]);
        }
    }

    public function down(Schema $schema): void
    {
        if (!$this->platform instanceof SQLitePlatform) {
            return; // Other databases get this schema from the baseline migration.
        }
        $schema->getTable('plugin_classifieds_listings')->dropColumn('search_text');
    }
}
