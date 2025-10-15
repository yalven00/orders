<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20240101000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create factories, collections, and orders tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE factories (
            id INT AUTO_INCREMENT NOT NULL,
            name VARCHAR(100) NOT NULL,
            country VARCHAR(100) DEFAULT NULL,
            website VARCHAR(255) DEFAULT NULL,
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            UNIQUE INDEX UNIQ_FACTORIES_NAME (name),
            INDEX IDX_FACTORIES_CREATED_AT (created_at),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE collections (
            id INT AUTO_INCREMENT NOT NULL,
            factory_id INT NOT NULL,
            name VARCHAR(100) NOT NULL,
            description LONGTEXT DEFAULT NULL,
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            UNIQUE INDEX UNIQ_COLLECTIONS_FACTORY_NAME (factory_id, name),
            INDEX IDX_COLLECTIONS_FACTORY_ID (factory_id),
            INDEX IDX_COLLECTIONS_CREATED_AT (created_at),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE orders (
            id INT AUTO_INCREMENT NOT NULL,
            factory_id INT NOT NULL,
            collection_id INT NOT NULL,
            article VARCHAR(255) NOT NULL,
            price NUMERIC(10, 2) NOT NULL,
            quantity INT NOT NULL DEFAULT 1,
            total NUMERIC(10, 2) NOT NULL,
            customer_name VARCHAR(255) NOT NULL,
            customer_email VARCHAR(255) NOT NULL,
            customer_phone VARCHAR(50) DEFAULT NULL,
            status VARCHAR(20) NOT NULL,
            ordered_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            INDEX IDX_ORDERS_ARTICLE (article),
            INDEX IDX_ORDERS_STATUS (status),
            INDEX IDX_ORDERS_ORDERED_AT (ordered_at),
            INDEX IDX_ORDERS_CUSTOMER_EMAIL (customer_email),
            INDEX IDX_ORDERS_CREATED_AT (created_at),
            INDEX IDX_ORDERS_FACTORY_COLLECTION (factory_id, collection_id),
            INDEX IDX_ORDERS_ORDERED_STATUS (ordered_at, status),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('ALTER TABLE collections ADD CONSTRAINT FK_COLLECTIONS_FACTORY_ID FOREIGN KEY (factory_id) REFERENCES factories (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE orders ADD CONSTRAINT FK_ORDERS_FACTORY_ID FOREIGN KEY (factory_id) REFERENCES factories (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE orders ADD CONSTRAINT FK_ORDERS_COLLECTION_ID FOREIGN KEY (collection_id) REFERENCES collections (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE orders DROP FOREIGN KEY FK_ORDERS_FACTORY_ID');
        $this->addSql('ALTER TABLE orders DROP FOREIGN KEY FK_ORDERS_COLLECTION_ID');
        $this->addSql('ALTER TABLE collections DROP FOREIGN KEY FK_COLLECTIONS_FACTORY_ID');
        $this->addSql('DROP TABLE factories');
        $this->addSql('DROP TABLE collections');
        $this->addSql('DROP TABLE orders');
    }
}