<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Test\Migration;

use Doctrine\DBAL\DriverManager;
use Isotope\CoreBundle\Migration\TemplateMigration;
use PHPUnit\Framework\TestCase;

final class TemplateMigrationTest extends TestCase
{
    public function testResetsIsotope2CollectionTemplatesOfNotifications(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $connection->executeStatement('CREATE TABLE tl_nc_notification (id INTEGER PRIMARY KEY, iso_collectionTpl TEXT)');
        $connection->insert('tl_nc_notification', ['id' => 1, 'iso_collectionTpl' => 'iso_collection_default']);
        $connection->insert('tl_nc_notification', ['id' => 2, 'iso_collectionTpl' => 'iso_collection_invoice']);
        $connection->insert('tl_nc_notification', ['id' => 3, 'iso_collectionTpl' => 'isotope/product_collection/custom']);
        $connection->insert('tl_nc_notification', ['id' => 4, 'iso_collectionTpl' => '']);

        $migration = new TemplateMigration($connection);

        try {
            $this->assertTrue($migration->shouldRun());
            $this->assertTrue($migration->run()->isSuccessful());
            $this->assertFalse($migration->shouldRun());

            $this->assertSame(
                ['1' => '', '2' => '', '3' => 'isotope/product_collection/custom', '4' => ''],
                array_map(strval(...), $connection->fetchAllKeyValue('SELECT id, iso_collectionTpl FROM tl_nc_notification ORDER BY id')),
            );
        } finally {
            $connection->close();
        }
    }
}
