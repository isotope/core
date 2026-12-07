<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Test\Migration;

use Doctrine\DBAL\DriverManager;
use Isotope\CoreBundle\Migration\Event\ModuleToElementMigrationEvent;
use Isotope\CoreBundle\Migration\EventListener\CheckoutMethodsListener;
use Isotope\CoreBundle\Migration\EventListener\OrderConditionListener;
use Isotope\CoreBundle\Migration\ModuleToElementMigration;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;

final class ModuleToElementMigrationTest extends TestCase
{
    public function testCheckoutConditionStepsAreMigrated(): void
    {
        $conditions = serialize([['step' => 'ShippingMethod', 'form' => 5, 'position' => 'before']]);

        $event = new ModuleToElementMigrationEvent(
            ['type' => 'iso_checkout', 'iso_order_conditions' => $conditions],
            ['type' => 'iso_checkout'],
            ['iso_order_conditions' => $conditions],
        );

        (new OrderConditionListener())($event);

        $this->assertSame(
            serialize([['step' => 'shipping', 'form' => 5, 'position' => 'before']]),
            $event->jsonData['iso_order_conditions'],
        );
    }

    public function testCheckoutMethodsAreMovedToTheStoreConfigs(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $connection->executeStatement('CREATE TABLE tl_iso_config (id INTEGER PRIMARY KEY, name TEXT)');
        $connection->insert('tl_iso_config', ['id' => 1, 'name' => 'Shop']);
        $connection->insert('tl_iso_config', ['id' => 2, 'name' => 'Other shop']);

        $listener = new CheckoutMethodsListener($connection);

        try {
            foreach ([[['3', '5'], ['2']], [['5', '7'], []]] as [$payments, $shippings]) {
                $data = ['type' => 'iso_checkout', 'iso_payment_modules' => serialize($payments), 'iso_shipping_modules' => serialize($shippings)];
                $event = new ModuleToElementMigrationEvent($data, ['type' => 'iso_checkout'], $data);

                $listener($event);

                $this->assertArrayNotHasKey('iso_payment_modules', $event->jsonData);
                $this->assertArrayNotHasKey('iso_shipping_modules', $event->jsonData);
            }

            $this->assertSame(
                [
                    ['id' => 1, 'payment_ids' => '3,5,7', 'shipping_ids' => '2'],
                    ['id' => 2, 'payment_ids' => '3,5,7', 'shipping_ids' => '2'],
                ],
                $connection->fetchAllAssociative('SELECT id, payment_ids, shipping_ids FROM tl_iso_config ORDER BY id'),
            );
        } finally {
            $connection->close();
        }
    }

    public function testListenerJsonReplacesAnExistingJsonColumn(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $connection->executeStatement('CREATE TABLE tl_module (id INTEGER PRIMARY KEY, name TEXT, type TEXT, jsonData TEXT)');
        $connection->executeStatement('CREATE TABLE tl_content (id INTEGER PRIMARY KEY AUTOINCREMENT, type TEXT, ptable TEXT, title TEXT, module INTEGER, cteAlias INTEGER, jsonData TEXT)');
        $connection->insert('tl_module', ['id' => 1, 'name' => 'Cart', 'type' => 'iso_cart', 'jsonData' => '{"extra":"stale value"}']);

        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(
            ModuleToElementMigrationEvent::class,
            static function (ModuleToElementMigrationEvent $event): void {
                $event->jsonData['extra'] = 'listener value';
            },
        );

        $migration = new ModuleToElementMigration($connection, $dispatcher);

        try {
            $this->assertTrue($migration->run()->isSuccessful());

            $data = json_decode($connection->fetchOne('SELECT jsonData FROM tl_content'), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('listener value', $data['extra']);
        } finally {
            $connection->close();
        }
    }
}
