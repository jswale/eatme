<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** What the Symfony site adds to the database of the former one. Does nothing where it is already there. */
final class Version20261217000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Favorites and recipe duration';
    }

    // MySQL commits each change of structure on its own
    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $prefix = $_SERVER['DATABASE_TABLE_PREFIX'] ?? $_ENV['DATABASE_TABLE_PREFIX'] ?? '';
        $this->abortIf(!$schema->hasTable($prefix.'recipie'), 'The tables of the site are missing, check DATABASE_TABLE_PREFIX.');

        $recipie = $schema->getTable($prefix.'recipie');
        if (!$recipie->hasColumn('duration')) {
            $recipie->addColumn('duration', 'integer', ['notnull' => false]);
        }

        if (!$schema->hasTable($prefix.'favorite')) {
            $favorite = $schema->createTable($prefix.'favorite');
            $favorite->addColumn('recipie_id', 'integer');
            $favorite->addColumn('user_id', 'integer');
            $favorite->setPrimaryKey(['recipie_id', 'user_id']);
            $favorite->addIndex(['recipie_id']);
            $favorite->addIndex(['user_id']);
            $favorite->addForeignKeyConstraint($prefix.'recipie', ['recipie_id'], ['id'], ['onDelete' => 'CASCADE']);
            $favorite->addForeignKeyConstraint($prefix.'user', ['user_id'], ['id'], ['onDelete' => 'CASCADE']);
        }
    }
}
