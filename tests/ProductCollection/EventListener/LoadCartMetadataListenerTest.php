<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Test\ProductCollection\EventListener;

use Isotope\CoreBundle\Model\AddressModel;
use Isotope\CoreBundle\Model\ProductCollectionModel;
use Isotope\CoreBundle\ModelType\PaymentRegistry;
use Isotope\CoreBundle\ModelType\ShippingRegistry;
use Isotope\CoreBundle\ProductCollection\Cart\Cart;
use Isotope\CoreBundle\ProductCollection\Event\LoadCollectionTransactionEvent;
use Isotope\CoreBundle\ProductCollection\EventListener\LoadCartMetadataListener;
use Isotope\CoreBundle\Test\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class LoadCartMetadataListenerTest extends TestCase
{
    #[DataProvider('billingAddressProvider')]
    public function testLoadsOnlyStoredBillingAddresses(int $id, bool $found): void
    {
        $defaultAddress = $this->createClassWithPropertiesStub(AddressModel::class, ['country' => 'ch']);
        $storedAddress = $found ? $this->createClassWithPropertiesStub(AddressModel::class, ['id' => $id, 'country' => 'de']) : null;
        $context = $this->createStoreContext()->setMemberId(42)->setDefaultBillingAddress($defaultAddress);
        $cart = new Cart($context->getIdentifier());
        $model = $this->createClassWithPropertiesStub(ProductCollectionModel::class, ['billing_address_id' => $id]);

        $adapter = $this->createAdapterMock(['findById']);
        $adapter
            ->expects($this->exactly($id ? 1 : 0))
            ->method('findById')
            ->with($id)
            ->willReturn($storedAddress)
        ;

        $listener = new LoadCartMetadataListener(
            $this->createStub(PaymentRegistry::class),
            $this->createStub(ShippingRegistry::class),
            $this->createContaoFrameworkStub([AddressModel::class => $adapter]),
        );

        $listener(new LoadCollectionTransactionEvent($cart, $model, $context));

        $this->assertSame($storedAddress, $cart->getBillingAddress());
    }

    public static function billingAddressProvider(): iterable
    {
        yield 'no address selected' => [0, false];
        yield 'missing address' => [12, false];
        yield 'existing address' => [12, true];
    }
}
