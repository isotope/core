<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Test\Migration;

use Doctrine\DBAL\DriverManager;
use Isotope\CoreBundle\Migration\Event\ModuleToElementMigrationEvent;
use Isotope\CoreBundle\Migration\EventListener\OrderConditionListener;
use Isotope\CoreBundle\Migration\EventListener\ProductFilterSearchListener;
use Isotope\CoreBundle\Migration\ModuleToElementMigration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;

final class ModuleToElementMigrationTest extends TestCase
{
    #[DataProvider('productFilterSearchSettings')]
    public function testProductFilterSearchIsEnabledWhenConfigured(string $type, string|null $fields, string|null $expected): void
    {
        $event = new ModuleToElementMigrationEvent(
            ['type' => $type, 'iso_searchFields' => $fields],
            ['type' => $type],
            ['iso_searchFields' => $fields],
        );

        (new ProductFilterSearchListener())($event);

        $expectedJsonData = ['iso_searchFields' => $fields];

        if (null !== $expected) {
            $expectedJsonData['iso_enableSearch'] = $expected;
        }

        $this->assertSame($expectedJsonData, $event->jsonData);
    }

    public static function productFilterSearchSettings(): iterable
    {
        yield 'configured fields' => ['iso_productfilter', 'name,description', '1'];
        yield 'no fields' => ['iso_productfilter', '', null];
        yield 'unset fields' => ['iso_productfilter', null, null];
        yield 'serialized empty selection' => ['iso_productfilter', serialize([]), null];
        yield 'other module type' => ['iso_productlist', 'name', null];
    }

    #[DataProvider('checkoutConditionSteps')]
    public function testCheckoutConditionStepsAreMigrated(string $step, string $expected): void
    {
        $conditions = serialize([['step' => $step, 'form' => 5, 'position' => 'before']]);

        $event = new ModuleToElementMigrationEvent(
            ['type' => 'iso_checkout', 'iso_order_conditions' => $conditions],
            ['type' => 'iso_checkout'],
            ['iso_order_conditions' => $conditions],
        );

        (new OrderConditionListener())($event);

        $this->assertSame(
            serialize([['step' => $expected, 'form' => 5, 'position' => 'before']]),
            $event->jsonData['iso_order_conditions'],
        );
    }

    public static function checkoutConditionSteps(): iterable
    {
        yield 'billing address' => ['Isotope\\CheckoutStep\\BillingAddress', 'address'];
        yield 'shipping address' => ['Isotope\\CheckoutStep\\ShippingAddress', 'address'];
        yield 'shipping method' => ['Isotope\\CheckoutStep\\ShippingMethod', 'shipping'];
        yield 'payment method' => ['Isotope\\CheckoutStep\\PaymentMethod', 'payment'];
        yield 'order info' => ['Isotope\\CheckoutStep\\OrderInfo', '_summary'];
        yield 'order products' => ['Isotope\\CheckoutStep\\OrderProducts', '_summary'];
        yield 'leading namespace separator' => ['\\Isotope\\CheckoutStep\\OrderInfo', '_summary'];
        yield 'custom step with a matching short name' => ['Vendor\\CheckoutStep\\OrderInfo', 'Vendor\\CheckoutStep\\OrderInfo'];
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
