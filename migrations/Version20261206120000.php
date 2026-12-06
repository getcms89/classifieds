<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Migrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Creates the classifieds schema in one step on PostgreSQL and MySQL.
 *
 * SQLite installs reach the same schema through the earlier migrations, which only run
 * on SQLite. Later migrations of this plugin must run on every supported database.
 */
final class Version20261206120000 extends AbstractMigration
{
    private const POSTGRESQL = [
        'CREATE TABLE plugin_classifieds_topics (fields JSON NOT NULL, version INT DEFAULT 1 NOT NULL, slug VARCHAR(80) NOT NULL, label VARCHAR(80) NOT NULL, description VARCHAR(320) NOT NULL, active BOOLEAN NOT NULL, PRIMARY KEY (slug))',
        'CREATE TABLE plugin_classifieds_listings (id VARCHAR(32) NOT NULL, status VARCHAR(20) NOT NULL, title VARCHAR(120) NOT NULL, description TEXT NOT NULL, author VARCHAR(60) NOT NULL, search_text TEXT DEFAULT \'\' NOT NULL, details JSON NOT NULL, topic_values JSON DEFAULT NULL, photos JSON NOT NULL, published_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, expires_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, version INT DEFAULT 1 NOT NULL, owner_id VARCHAR(32) NOT NULL, category VARCHAR(20) NOT NULL, currency VARCHAR(3) NOT NULL, submitted_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, topic_slug VARCHAR(80) DEFAULT NULL, PRIMARY KEY (id))',
        'CREATE INDEX classifieds_status_dates ON plugin_classifieds_listings (status, published_at, expires_at)',
        'CREATE INDEX classifieds_owner_date ON plugin_classifieds_listings (owner_id, submitted_at)',
        'CREATE INDEX classifieds_topic ON plugin_classifieds_listings (topic_slug)',
        'ALTER TABLE plugin_classifieds_listings ADD CONSTRAINT FK_78A407BFA076FAD7 FOREIGN KEY (topic_slug) REFERENCES plugin_classifieds_topics (slug) NOT DEFERRABLE',
    ];

    private const MYSQL = [
        'CREATE TABLE plugin_classifieds_topics (fields JSON NOT NULL, version INT DEFAULT 1 NOT NULL, slug VARCHAR(80) NOT NULL, label VARCHAR(80) NOT NULL, description VARCHAR(320) NOT NULL, active TINYINT NOT NULL, PRIMARY KEY (slug)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`',
        'CREATE TABLE plugin_classifieds_listings (id VARCHAR(32) NOT NULL, status VARCHAR(20) NOT NULL, title VARCHAR(120) NOT NULL, description LONGTEXT NOT NULL, author VARCHAR(60) NOT NULL, search_text LONGTEXT NOT NULL, details JSON NOT NULL, topic_values JSON DEFAULT NULL, photos JSON NOT NULL, published_at DATETIME DEFAULT NULL, expires_at DATETIME DEFAULT NULL, version INT DEFAULT 1 NOT NULL, owner_id VARCHAR(32) NOT NULL, category VARCHAR(20) NOT NULL, currency VARCHAR(3) NOT NULL, submitted_at DATETIME NOT NULL, topic_slug VARCHAR(80) DEFAULT NULL, INDEX classifieds_status_dates (status, published_at, expires_at), INDEX classifieds_owner_date (owner_id, submitted_at), INDEX classifieds_topic (topic_slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`',
        'ALTER TABLE plugin_classifieds_listings ADD CONSTRAINT FK_78A407BFA076FAD7 FOREIGN KEY (topic_slug) REFERENCES plugin_classifieds_topics (slug)',
    ];

    /** Dropped in this order, so no table goes before one that references it. */
    private const TABLES = [
        'plugin_classifieds_listings',
        'plugin_classifieds_topics',
    ];

    public function getDescription(): string
    {
        return 'Create the classifieds schema on PostgreSQL and MySQL';
    }

    public function up(Schema $schema): void
    {
        if ($this->platform instanceof SQLitePlatform) {
            return; // SQLite builds this schema through the earlier migrations.
        }
        $this->abortIf(!$this->platform instanceof PostgreSQLPlatform && !$this->platform instanceof AbstractMySQLPlatform, 'CMS89 supports SQLite, PostgreSQL and MySQL.');

        foreach ($this->platform instanceof PostgreSQLPlatform ? self::POSTGRESQL : self::MYSQL as $sql) {
            $this->addSql($sql);
        }
    }

    public function down(Schema $schema): void
    {
        if ($this->platform instanceof SQLitePlatform) {
            return; // SQLite removes this schema through the earlier migrations.
        }

        foreach (self::TABLES as $table) {
            $this->addSql('DROP TABLE '.$table);
        }
    }

    public function isTransactional(): bool
    {
        // MySQL commits after every DDL statement, so a surrounding transaction cannot roll it back.
        return !$this->platform instanceof AbstractMySQLPlatform;
    }
}
