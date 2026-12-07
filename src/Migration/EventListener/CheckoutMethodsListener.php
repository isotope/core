<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Migration\EventListener;

use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Isotope\CoreBundle\Migration\Event\ModuleToElementMigrationEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Isotope 2 selected the payment and shipping methods in the checkout module,
 * Isotope 3 selects them in the store config. Adds the methods of every migrated
 * checkout module to all store configs.
 */
#[AsEventListener]
class CheckoutMethodsListener
{
    private const array FIELDS = [
        'iso_payment_modules' => 'payment_ids',
        'iso_shipping_modules' => 'shipping_ids',
    ];

    public function __construct(private readonly Connection $connection)
    {
    }

    public function __invoke(ModuleToElementMigrationEvent $event): void
    {
        if ('iso_checkout' !== $event->data['type']) {
            return;
        }

        $schemaManager = $this->connection->createSchemaManager();

        if (!$schemaManager->tableExists('tl_iso_config')) {
            return;
        }

        $table = $schemaManager->introspectTableByUnquotedName('tl_iso_config');

        foreach (self::FIELDS as $legacyField => $field) {
            $ids = array_filter(array_map(intval(...), StringUtil::deserialize($event->data[$legacyField] ?? null, true)));
            unset($event->jsonData[$legacyField]);

            if ([] === $ids) {
                continue;
            }

            if (!$table->hasColumn($field)) {
                $this->connection->executeStatement("ALTER TABLE tl_iso_config ADD COLUMN `$field` tinytext NULL");
                $table = $this->connection->createSchemaManager()->introspectTableByUnquotedName('tl_iso_config');
            }

            foreach ($this->connection->fetchAllKeyValue("SELECT id, $field FROM tl_iso_config") as $configId => $value) {
                $merged = array_unique([...array_filter(array_map(intval(...), explode(',', (string) $value))), ...$ids]);

                $this->connection->update('tl_iso_config', [$field => implode(',', $merged)], ['id' => $configId]);
            }
        }
    }
}
