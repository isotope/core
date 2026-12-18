<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Test\Migration;

use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Isotope\CoreBundle\Migration\PricesMigration;
use PHPUnit\Framework\TestCase;

final class PricesMigrationTest extends TestCase
{
    public function testTurnsTheLimitsOfAdvancedPricesIntoRules(): void
    {
        $connection = $this->createDatabase();
        $connection->executeStatement('CREATE TABLE tl_iso_rule (id INTEGER PRIMARY KEY AUTOINCREMENT, tstamp INTEGER, name TEXT, enabled INTEGER)');
        $connection->executeStatement('CREATE TABLE tl_iso_rule_condition (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, sorting INTEGER, tstamp INTEGER, type TEXT, operator TEXT, config_ids TEXT, member_groups TEXT, start TEXT, stop TEXT)');

        $this->addPrice($connection, 1, 10, ['1' => '80.00']);
        $this->addPrice($connection, 2, 10, ['1' => '70.00', '5' => '65.00'], memberGroup: 3, start: '1735686000', stop: '1738364400');
        $this->addPrice($connection, 3, 10, ['1' => '75.00'], configId: 2);
        $this->addPrice($connection, 4, 11, ['1' => '60.00'], configId: 2);

        $migration = new PricesMigration($connection);

        try {
            $this->assertTrue($migration->shouldRun());
            $this->assertTrue($migration->run()->isSuccessful());
            $this->assertFalse($migration->shouldRun());

            $this->assertSame(
                [
                    ['price_tiers' => ['1' => '75.00'], 'tax_class' => 0, 'rule' => '1'],
                    ['price_tiers' => ['1' => '70.00', '5' => '65.00'], 'tax_class' => 0, 'rule' => '2'],
                    ['price_tiers' => ['1' => '80.00'], 'tax_class' => 0, 'rule' => ''],
                ],
                StringUtil::deserialize($connection->fetchOne('SELECT prices FROM tl_iso_product WHERE id = 10')),
            );

            // Prices with the same limits share the rule
            $this->assertSame(
                [['price_tiers' => ['1' => '60.00'], 'tax_class' => 0, 'rule' => '1']],
                StringUtil::deserialize($connection->fetchOne('SELECT prices FROM tl_iso_product WHERE id = 11')),
            );

            $this->assertSame(
                [
                    ['pid' => 1, 'type' => 'store_config', 'operator' => 'has_one', 'config_ids' => '2', 'member_groups' => null, 'start' => null, 'stop' => null],
                    ['pid' => 2, 'type' => 'member_groups', 'operator' => 'has_one', 'config_ids' => null, 'member_groups' => '3', 'start' => null, 'stop' => null],
                    ['pid' => 2, 'type' => 'store_date', 'operator' => null, 'config_ids' => null, 'member_groups' => null, 'start' => '1735686000', 'stop' => '1738364399'],
                ],
                $connection->fetchAllAssociative('SELECT pid, type, operator, config_ids, member_groups, start, stop FROM tl_iso_rule_condition ORDER BY pid, sorting'),
            );

            $this->assertSame(['1', '1'], array_map(strval(...), $connection->fetchFirstColumn('SELECT enabled FROM tl_iso_rule')));
        } finally {
            $connection->close();
        }
    }

    public function testWaitsForTheRuleTablesIfPricesHaveLimits(): void
    {
        $connection = $this->createDatabase();
        $this->addPrice($connection, 1, 10, ['1' => '80.00']);

        try {
            $this->assertTrue((new PricesMigration($connection))->shouldRun());

            $this->addPrice($connection, 2, 10, ['1' => '70.00'], configId: 2);

            $this->assertFalse((new PricesMigration($connection))->shouldRun());
        } finally {
            $connection->close();
        }
    }

    private function createDatabase(): Connection
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $connection->executeStatement('CREATE TABLE tl_iso_producttype (id INTEGER PRIMARY KEY, prices INTEGER)');
        $connection->executeStatement('CREATE TABLE tl_iso_product (id INTEGER PRIMARY KEY, pid INTEGER, type INTEGER)');
        $connection->executeStatement("CREATE TABLE tl_iso_product_price (id INTEGER PRIMARY KEY, pid INTEGER, tax_class INTEGER, config_id INTEGER, member_group INTEGER, start TEXT DEFAULT '', stop TEXT DEFAULT '')");
        $connection->executeStatement('CREATE TABLE tl_iso_product_pricetier (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, min INTEGER, price TEXT)');

        $connection->insert('tl_iso_producttype', ['id' => 1, 'prices' => 1]);
        $connection->insert('tl_iso_product', ['id' => 10, 'pid' => 0, 'type' => 1]);
        $connection->insert('tl_iso_product', ['id' => 11, 'pid' => 0, 'type' => 1]);

        return $connection;
    }

    private function addPrice(Connection $connection, int $id, int $productId, array $tiers, int $configId = 0, int $memberGroup = 0, string $start = '', string $stop = ''): void
    {
        $connection->insert('tl_iso_product_price', [
            'id' => $id,
            'pid' => $productId,
            'tax_class' => 0,
            'config_id' => $configId,
            'member_group' => $memberGroup,
            'start' => $start,
            'stop' => $stop,
        ]);

        foreach ($tiers as $min => $price) {
            $connection->insert('tl_iso_product_pricetier', ['pid' => $id, 'min' => $min, 'price' => $price]);
        }
    }
}
