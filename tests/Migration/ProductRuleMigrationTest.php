<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Test\Migration;

use Contao\StringUtil;
use Doctrine\DBAL\DriverManager;
use Isotope\CoreBundle\Migration\ProductRuleMigration;
use PHPUnit\Framework\TestCase;

final class ProductRuleMigrationTest extends TestCase
{
    public function testTurnsProductRulesIntoAdvancedPrices(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $connection->executeStatement(
            <<<'SQL'
                CREATE TABLE tl_iso_rule (
                    id INTEGER PRIMARY KEY, name TEXT, type TEXT, enabled TEXT DEFAULT '1', discount TEXT, applyTo TEXT, rounding TEXT DEFAULT 'down',
                    startDate TEXT DEFAULT '', endDate TEXT DEFAULT '', startTime TEXT DEFAULT '', endTime TEXT DEFAULT '', enableCode TEXT DEFAULT '',
                    memberRestrictions TEXT DEFAULT 'none', productRestrictions TEXT, productCondition TEXT DEFAULT '1', configRestrictions TEXT DEFAULT '',
                    attributeName TEXT DEFAULT '', minItemQuantity INTEGER DEFAULT 0, maxItemQuantity INTEGER DEFAULT 0, minSubtotal INTEGER DEFAULT 0,
                    maxSubtotal INTEGER DEFAULT 0, limitPerMember INTEGER DEFAULT 0, limitPerConfig INTEGER DEFAULT 0
                )
                SQL,
        );

        $connection->executeStatement('CREATE TABLE tl_iso_rule_restriction (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, type TEXT, object_id INTEGER)');
        $connection->executeStatement('CREATE TABLE tl_iso_rule_condition (id INTEGER PRIMARY KEY AUTOINCREMENT, pid INTEGER, tstamp INTEGER, sorting INTEGER, type TEXT, start TEXT, stop TEXT)');
        $connection->executeStatement('CREATE TABLE tl_iso_producttype (id INTEGER PRIMARY KEY, prices INTEGER DEFAULT 0)');
        $connection->executeStatement("CREATE TABLE tl_iso_product (id INTEGER PRIMARY KEY, pid INTEGER, type INTEGER, language TEXT DEFAULT '', price TEXT, prices TEXT)");

        $connection->insert('tl_iso_producttype', ['id' => 1]);
        $connection->insert('tl_iso_producttype', ['id' => 2]);
        $connection->insert('tl_iso_product', ['id' => 10, 'pid' => 0, 'type' => 1, 'price' => serialize(['price' => '100.00', 'tax_class' => '1'])]);
        $connection->insert('tl_iso_product', ['id' => 11, 'pid' => 10, 'type' => 0, 'price' => serialize(['price' => '120.00', 'tax_class' => '1'])]);
        $connection->insert('tl_iso_product', ['id' => 20, 'pid' => 0, 'type' => 2, 'price' => serialize(['price' => '50.00', 'tax_class' => ''])]);

        // Early bird for product 10 and its variants, sale for product type 2, and a coupon that cannot be migrated
        $connection->insert('tl_iso_rule', ['id' => 1, 'name' => 'Early bird', 'type' => 'product', 'discount' => '-10%', 'applyTo' => 'products', 'productRestrictions' => 'products', 'endDate' => '1735686000']);
        $connection->insert('tl_iso_rule', ['id' => 2, 'name' => 'Sale', 'type' => 'product', 'discount' => '-5', 'applyTo' => 'products', 'productRestrictions' => 'producttypes', 'startDate' => '1738364400']);
        $connection->insert('tl_iso_rule', ['id' => 3, 'name' => 'Coupon', 'type' => 'product', 'discount' => '-20%', 'applyTo' => 'products', 'productRestrictions' => 'products', 'enableCode' => '1']);
        $connection->insert('tl_iso_rule_restriction', ['pid' => 1, 'type' => 'products', 'object_id' => 10]);
        $connection->insert('tl_iso_rule_restriction', ['pid' => 2, 'type' => 'producttypes', 'object_id' => 2]);
        $connection->insert('tl_iso_rule_restriction', ['pid' => 3, 'type' => 'products', 'object_id' => 10]);

        $migration = new ProductRuleMigration($connection);

        try {
            $this->assertTrue($migration->shouldRun());

            $result = $migration->run();

            $this->assertTrue($result->isSuccessful());
            $this->assertSame('Turned Isotope 2 product rules into advanced prices: Early bird, Sale. Not supported, recreate them by hand: Coupon', $result->getMessage());
            $this->assertFalse($migration->shouldRun());

            $prices = array_map(
                static fn ($value) => StringUtil::deserialize($value),
                $connection->fetchAllKeyValue('SELECT id, prices FROM tl_iso_product ORDER BY id'),
            );

            $this->assertSame(
                [
                    10 => [
                        ['price_tiers' => [1 => '90.00'], 'tax_class' => '1', 'rule' => '1'],
                        ['price_tiers' => [1 => '100.00'], 'tax_class' => '1', 'rule' => ''],
                    ],
                    11 => [
                        ['price_tiers' => [1 => '108.00'], 'tax_class' => '1', 'rule' => '1'],
                        ['price_tiers' => [1 => '120.00'], 'tax_class' => '1', 'rule' => ''],
                    ],
                    20 => [
                        ['price_tiers' => [1 => '45.00'], 'tax_class' => '', 'rule' => '2'],
                        ['price_tiers' => [1 => '50.00'], 'tax_class' => '', 'rule' => ''],
                    ],
                ],
                $prices,
            );

            $this->assertSame(['1', '1'], array_map(strval(...), $connection->fetchFirstColumn('SELECT prices FROM tl_iso_producttype ORDER BY id')));

            $this->assertSame(
                [
                    ['pid' => 1, 'type' => 'store_date', 'start' => null, 'stop' => '1735686000'],
                    ['pid' => 2, 'type' => 'store_date', 'start' => '1738364400', 'stop' => null],
                ],
                $connection->fetchAllAssociative('SELECT pid, type, start, stop FROM tl_iso_rule_condition ORDER BY pid'),
            );
        } finally {
            $connection->close();
        }
    }

    public function testRoundsPercentagesLikeIsotope2(): void
    {
        // 10% of 33.33 is 3.333: "down" rounds the change towards zero, "up" away from it
        $this->assertEqualsWithDelta(30.0, ProductRuleMigration::applyDiscount(33.33, '-10%', 'down'), 0.001);
        $this->assertEqualsWithDelta(29.99, ProductRuleMigration::applyDiscount(33.33, '-10%', 'up'), 0.001);
        $this->assertEqualsWithDelta(30.0, ProductRuleMigration::applyDiscount(33.33, '-10%', 'normal'), 0.001);
        $this->assertEqualsWithDelta(36.66, ProductRuleMigration::applyDiscount(33.33, '+10%', 'down'), 0.001);
        $this->assertEqualsWithDelta(36.67, ProductRuleMigration::applyDiscount(33.33, '+10%', 'up'), 0.001);
        $this->assertEqualsWithDelta(0.0, ProductRuleMigration::applyDiscount(10.0, '-20', 'down'), PHP_FLOAT_EPSILON);
    }

    public function testReportsOverlappingPeriods(): void
    {
        $rules = [
            1 => ['name' => 'Early', 'startDate' => '', 'endDate' => '100'],
            2 => ['name' => 'Late', 'startDate' => '200', 'endDate' => '300'],
            3 => ['name' => 'Sale', 'startDate' => '250', 'endDate' => ''],
        ];

        $this->assertSame([], ProductRuleMigration::getOverlappingRules($rules, [10 => ['rules' => [['rule' => '1'], ['rule' => '2']]]]));
        $this->assertSame(['Late / Sale'], ProductRuleMigration::getOverlappingRules($rules, [10 => ['rules' => [['rule' => '2'], ['rule' => '3']]]]));
        $this->assertSame([], ProductRuleMigration::getOverlappingRules($rules, [10 => ['rules' => [['rule' => '2']]], 11 => ['rules' => [['rule' => '3']]]]));
    }
}
