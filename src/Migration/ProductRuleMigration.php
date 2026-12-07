<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Migration;

use Contao\CoreBundle\Migration\AbstractMigration;
use Contao\CoreBundle\Migration\MigrationResult;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;

/**
 * Isotope 3 has no product rules anymore, but an advanced price can depend on a
 * rule, and the first price whose rule applies is used. This turns Isotope 2
 * product rules that change the price of selected products or product types,
 * optionally within a period, into advanced prices: the rule gets a date
 * condition and each product gets one price per rule plus its normal price.
 *
 * Rules with other limits (coupon codes, members, quantities, subtotals, times
 * of day, …) are not migrated and listed in the result.
 *
 * @internal
 */
class ProductRuleMigration extends AbstractMigration
{
    private const array LEGACY_COLUMNS = [
        'type',
        'discount',
        'applyto',
        'rounding',
        'startdate',
        'enddate',
        'starttime',
        'endtime',
        'enablecode',
        'memberrestrictions',
        'productrestrictions',
        'productcondition',
        'configrestrictions',
        'attributename',
        'minitemquantity',
        'maxitemquantity',
        'minsubtotal',
        'maxsubtotal',
        'limitpermember',
        'limitperconfig',
    ];

    public function __construct(private readonly Connection $connection)
    {
    }

    public function shouldRun(): bool
    {
        $schemaManager = $this->connection->createSchemaManager();

        if (!$schemaManager->tablesExist(['tl_iso_rule', 'tl_iso_rule_restriction', 'tl_iso_rule_condition', 'tl_iso_product', 'tl_iso_producttype'])) {
            return false;
        }

        // Wait for the PricesMigration, which would overwrite the advanced prices
        if ($schemaManager->tableExists('tl_iso_product_price') || !$schemaManager->introspectTableByUnquotedName('tl_iso_product')->hasColumn('prices')) {
            return false;
        }

        $columns = array_map(
            static fn ($column): string => strtolower($column->getName()),
            $schemaManager->introspectTableByUnquotedName('tl_iso_rule')->getColumns(),
        );

        if ([] !== array_diff(self::LEGACY_COLUMNS, $columns) || !$schemaManager->introspectTableByUnquotedName('tl_iso_producttype')->hasColumn('prices')) {
            return false;
        }

        return [] !== array_diff(array_keys($this->getSupportedRules()), $this->getMigratedRuleIds());
    }

    public function run(): MigrationResult
    {
        $rules = array_diff_key($this->getSupportedRules(), array_flip($this->getMigratedRuleIds()));
        $pricesByProduct = [];

        // Products that already have advanced prices keep them
        $advancedTypes = array_map(intval(...), $this->connection->fetchFirstColumn('SELECT id FROM tl_iso_producttype WHERE prices = 1'));

        foreach ($rules as $ruleId => $rule) {
            foreach ($this->getProducts($ruleId) as $product) {
                $base = StringUtil::deserialize($product['price'], true);

                if (!is_numeric($base['price'] ?? null) || \in_array($product['type'], $advancedTypes, true)) {
                    continue;
                }

                $pricesByProduct[$product['id']]['type'] = $product['type'];
                $pricesByProduct[$product['id']]['base'] = $base;

                $pricesByProduct[$product['id']]['rules'][] = [
                    'price_tiers' => [1 => number_format(self::applyDiscount((float) $base['price'], $rule['discount'], $rule['rounding']), 2, '.', '')],
                    'tax_class' => $base['tax_class'] ?? '',
                    'rule' => (string) $ruleId,
                ];
            }

            if ('' !== $rule['startDate'] || '' !== $rule['endDate']) {
                $this->connection->insert('tl_iso_rule_condition', [
                    'pid' => $ruleId,
                    'tstamp' => time(),
                    'sorting' => 128,
                    'type' => 'store_date',
                    'start' => '' === $rule['startDate'] ? null : $rule['startDate'],
                    'stop' => '' === $rule['endDate'] ? null : $rule['endDate'],
                ]);
            }
        }

        foreach ($pricesByProduct as $productId => $data) {
            $prices = [
                ...$data['rules'],
                ['price_tiers' => [1 => (string) $data['base']['price']], 'tax_class' => $data['base']['tax_class'] ?? '', 'rule' => ''],
            ];

            $this->connection->update('tl_iso_product', ['prices' => serialize($prices)], ['id' => $productId]);
            $this->connection->update('tl_iso_producttype', ['prices' => 1], ['id' => $data['type']]);
        }

        $message = 'Turned Isotope 2 product rules into advanced prices: '.implode(', ', array_column($rules, 'name'));

        if ([] !== ($overlapping = self::getOverlappingRules($rules, $pricesByProduct))) {
            // Isotope 2 added up all rules, an advanced price uses only the first one that applies
            $message .= '. Overlapping periods, check the prices: '.implode(', ', $overlapping);
        }

        if ([] !== ($skipped = array_diff_key($this->getProductRules(), $this->getSupportedRules()))) {
            $message .= '. Not supported, recreate them by hand: '.implode(', ', array_column($skipped, 'name'));
        }

        return $this->createResult(true, $message);
    }

    /**
     * The new product price, rounded like Isotope 2 rounded percentage discounts
     * ("up" away from zero, "down" towards zero).
     */
    public static function applyDiscount(float $price, string $discount, string $rounding): float
    {
        $discount = trim($discount);

        if (!str_ends_with($discount, '%')) {
            return max(0.0, $price + (float) $discount);
        }

        $change = round($price * (float) rtrim($discount, '%') / 100 * 100, 4);

        $change = match ($rounding) {
            'normal' => round($change),
            'up' => $change > 0 ? ceil($change) : floor($change),
            default => $change > 0 ? floor($change) : ceil($change),
        };

        return max(0.0, $price + $change / 100);
    }

    /**
     * Names of rules whose periods overlap for the same product.
     *
     * @param array<int, array{name: string, startDate: string, endDate: string, ...}> $rules
     * @param array<int, array{rules: list<array{rule: string, ...}>, ...}>            $pricesByProduct
     *
     * @return list<string>
     */
    public static function getOverlappingRules(array $rules, array $pricesByProduct): array
    {
        $names = [];

        foreach ($pricesByProduct as $data) {
            $ids = array_map(intval(...), array_column($data['rules'], 'rule'));

            foreach ($ids as $i => $a) {
                foreach (\array_slice($ids, $i + 1) as $b) {
                    $startA = '' === $rules[$a]['startDate'] ? PHP_INT_MIN : (int) $rules[$a]['startDate'];
                    $endA = '' === $rules[$a]['endDate'] ? PHP_INT_MAX : (int) $rules[$a]['endDate'];
                    $startB = '' === $rules[$b]['startDate'] ? PHP_INT_MIN : (int) $rules[$b]['startDate'];
                    $endB = '' === $rules[$b]['endDate'] ? PHP_INT_MAX : (int) $rules[$b]['endDate'];

                    if ($startA <= $endB && $startB <= $endA) {
                        $names[] = $rules[$a]['name'].' / '.$rules[$b]['name'];
                    }
                }
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * @return array<int, array{name: string, discount: string, rounding: string, startDate: string, endDate: string}>
     */
    private function getSupportedRules(): array
    {
        $rules = [];

        foreach ($this->getProductRules() as $id => $row) {
            $isSupported = preg_match('/^[+-]?\d+(\.\d+)?%?$/', trim($row['discount']))
                && 'products' === $row['applyTo']
                && \in_array($row['productRestrictions'], ['products', 'producttypes'], true)
                && '1' === $row['productCondition']
                && '' === $row['enableCode']
                && \in_array($row['memberRestrictions'], ['', 'none'], true)
                && \in_array($row['configRestrictions'], ['', '0'], true)
                && '' === $row['attributeName']
                && '' === $row['startTime'] && '' === $row['endTime']
                && 0.0 === (float) $row['minItemQuantity'] && 0.0 === (float) $row['maxItemQuantity']
                && 0.0 === (float) $row['minSubtotal'] && 0.0 === (float) $row['maxSubtotal']
                && 0.0 === (float) $row['limitPerMember'] && 0.0 === (float) $row['limitPerConfig'];

            if ($isSupported) {
                $rules[$id] = [
                    'name' => $row['name'],
                    'discount' => $row['discount'],
                    'rounding' => $row['rounding'],
                    'startDate' => $row['startDate'],
                    'endDate' => $row['endDate'],
                ];
            }
        }

        return $rules;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function getProductRules(): array
    {
        $rules = [];

        foreach ($this->connection->fetchAllAssociative("SELECT * FROM tl_iso_rule WHERE type = 'product' ORDER BY id") as $row) {
            $rules[(int) $row['id']] = array_map(static fn ($value): string => (string) $value, $row);
        }

        return $rules;
    }

    /**
     * The products a rule applies to, including variants with their own price.
     *
     * @return list<array{id: int, type: int, price: string}>
     */
    private function getProducts(int $ruleId): array
    {
        $rows = $this->connection->fetchAllAssociative(
            <<<'SQL'
                SELECT DISTINCT p.id, CASE WHEN p.pid = 0 THEN p.type ELSE parent.type END AS type, p.price
                FROM tl_iso_product p
                LEFT JOIN tl_iso_product parent ON parent.id = p.pid
                JOIN tl_iso_rule_restriction r ON r.pid = :rule
                    AND (
                        (r.type = 'products' AND r.object_id IN (p.id, p.pid))
                        OR (r.type = 'producttypes' AND r.object_id = CASE WHEN p.pid = 0 THEN p.type ELSE parent.type END)
                    )
                WHERE p.price IS NOT NULL AND p.language = ''
                ORDER BY p.id
                SQL,
            ['rule' => $ruleId],
        );

        return array_map(
            static fn (array $row): array => ['id' => (int) $row['id'], 'type' => (int) $row['type'], 'price' => (string) $row['price']],
            $rows,
        );
    }

    /**
     * Rules that an advanced price already uses, so this runs once.
     *
     * @return list<int>
     */
    private function getMigratedRuleIds(): array
    {
        $ids = [];

        foreach ($this->connection->fetchFirstColumn('SELECT prices FROM tl_iso_product WHERE prices IS NOT NULL') as $value) {
            foreach (StringUtil::deserialize($value, true) as $price) {
                if (\is_array($price) && is_numeric($price['rule'] ?? null)) {
                    $ids[] = (int) $price['rule'];
                }
            }
        }

        return array_values(array_unique($ids));
    }
}
