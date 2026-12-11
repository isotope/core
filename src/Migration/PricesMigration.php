<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Migration;

use Contao\CoreBundle\Migration\AbstractMigration;
use Contao\CoreBundle\Migration\MigrationResult;
use Doctrine\DBAL\Connection;

/**
 * @internal
 */
class PricesMigration extends AbstractMigration
{
    /**
     * @var array<string, string>
     */
    private array $rules = [];

    public function __construct(private readonly Connection $connection)
    {
    }

    public function shouldRun(): bool
    {
        $schemaManager = $this->connection->createSchemaManager();

        if (!$schemaManager->tablesExist(['tl_iso_product', 'tl_iso_product_price', 'tl_iso_product_pricetier'])) {
            return false;
        }

        // Prices limited to a store config, member group or period become rules, so
        // wait until the database update has created the Isotope 3 rule tables
        if (!$schemaManager->tablesExist(['tl_iso_rule', 'tl_iso_rule_condition'])) {
            return 0 === (int) $this->connection->fetchOne(
                "SELECT COUNT(*) FROM tl_iso_product_price WHERE config_id > 0 OR member_group > 0 OR COALESCE(start, '') != '' OR COALESCE(stop, '') != ''",
            );
        }

        return true;
    }

    public function run(): MigrationResult
    {
        $this->addPricesFields();

        $advancedPrices = [];
        $advancedTypes = $this->getProductTypePrices();

        /** @var list<array{
         *     pid: int,
         *     tax_class: int,
         *     config_id: int,
         *     member_group: int,
         *     start: string,
         *     stop: string,
         *     tier_keys: string,
         *     tier_values: string,
         *     type: int,
         *     parent_type: int
         * }> $prices
         */
        $prices = $this->connection->fetchAllAssociative(
            <<<'SQL'
                SELECT
                    tl_iso_product_price.*,
                    GROUP_CONCAT(tl_iso_product_pricetier.min) AS tier_keys,
                    GROUP_CONCAT(tl_iso_product_pricetier.price) AS tier_values,
                    p.type,
                    pp.type AS parent_type
                FROM tl_iso_product_price
                LEFT JOIN tl_iso_product_pricetier ON tl_iso_product_pricetier.pid = tl_iso_product_price.id
                LEFT JOIN tl_iso_product p ON p.id=tl_iso_product_price.pid
                LEFT JOIN tl_iso_product pp ON pp.id=p.pid
                GROUP BY tl_iso_product_price.id
                ORDER BY config_id DESC, member_group DESC, start DESC, stop DESC
                SQL,
        );

        foreach ($prices as $price) {
            $tiers = array_combine(explode(',', (string) $price['tier_keys']), explode(',', (string) $price['tier_values']));

            if ($advancedTypes[$price['type'] ?: $price['parent_type']] ?? false) {
                $advancedPrices[$price['pid']][] = [
                    'price_tiers' => $tiers,
                    'tax_class' => $price['tax_class'],
                    'rule' => $this->getRuleId((int) $price['config_id'], (int) $price['member_group'], (string) $price['start'], (string) $price['stop']),
                ];

                continue;
            }

            // Ignore advanced prices when not enabled for current product (leftover data?!)
            if (!isset($tiers[1]) || $price['config_id'] || $price['member_group'] || $price['start'] || $price['stop']) {
                continue;
            }

            $this->connection->executeStatement(
                'UPDATE tl_iso_product SET price=? WHERE id=?',
                [
                    serialize([
                        'price' => $tiers[1],
                        'tax_class' => $price['tax_class'],
                    ]),
                    $price['pid'],
                ],
            );
        }

        foreach ($advancedPrices as $productId => $prices) {
            $this->connection->executeStatement(
                'UPDATE tl_iso_product SET prices=? WHERE id=?',
                [serialize($prices), $productId],
            );
        }

        $this->connection->executeStatement('DROP TABLE tl_iso_product_price');
        $this->connection->executeStatement('DROP TABLE tl_iso_product_pricetier');

        return $this->createResult(true);
    }

    /**
     * Creates a rule with the limits of an Isotope 2 advanced price, because Isotope 3
     * only checks the rule of an advanced price. Prices with the same limits share a rule.
     */
    private function getRuleId(int $configId, int $memberGroup, string $start, string $stop): string
    {
        $conditions = [];
        $name = [];

        if ($configId > 0) {
            $conditions[] = ['type' => 'store_config', 'operator' => 'has_one', 'config_ids' => (string) $configId];
            $name[] = 'store config ID '.$configId;
        }

        if ($memberGroup > 0) {
            $conditions[] = ['type' => 'member_groups', 'operator' => 'has_one', 'member_groups' => (string) $memberGroup];
            $name[] = 'member group ID '.$memberGroup;
        }

        if ('' !== $start || '' !== $stop) {
            // Isotope 2 ended a price before the stop time, Isotope 3 includes the stop second
            $conditions[] = ['type' => 'store_date', 'start' => '' === $start ? null : $start, 'stop' => '' === $stop ? null : (string) ((int) $stop - 1)];
            $name[] = ('' === $start ? '' : date('Y-m-d H:i', (int) $start)).' – '.('' === $stop ? '' : date('Y-m-d H:i', (int) $stop));
        }

        if ([] === $conditions) {
            return '';
        }

        $key = serialize($conditions);

        if (isset($this->rules[$key])) {
            return $this->rules[$key];
        }

        $this->connection->insert('tl_iso_rule', [
            'tstamp' => time(),
            'name' => 'Price: '.implode(', ', $name),
            'enabled' => 1,
        ]);

        $ruleId = (string) $this->connection->lastInsertId();

        foreach ($conditions as $i => $condition) {
            $this->connection->insert('tl_iso_rule_condition', [
                'pid' => $ruleId,
                'sorting' => ($i + 1) * 128,
                'tstamp' => time(),
                ...$condition,
            ]);
        }

        return $this->rules[$key] = $ruleId;
    }

    private function addPricesFields(): void
    {
        $table = $this->connection->createSchemaManager()->introspectTableByUnquotedName('tl_iso_product');

        if (!$table->hasColumn('price')) {
            $this->connection->executeStatement('ALTER TABLE tl_iso_product ADD COLUMN `price` text NULL');
        }

        if (!$table->hasColumn('prices')) {
            $this->connection->executeStatement('ALTER TABLE tl_iso_product ADD COLUMN `prices` text NULL');
        }
    }

    /**
     * @return array<int, bool>
     */
    private function getProductTypePrices(): array
    {
        $prices = $this->connection->fetchAllKeyValue('SELECT id, prices FROM tl_iso_producttype');

        return array_map(boolval(...), $prices);
    }
}
