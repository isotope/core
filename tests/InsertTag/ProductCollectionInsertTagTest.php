<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Test\InsertTag;

use Contao\CoreBundle\InsertTag\ResolvedInsertTag;
use Contao\CoreBundle\InsertTag\ResolvedParameters;
use Isotope\CoreBundle\InsertTag\ProductCollectionInsertTag;
use Isotope\CoreBundle\Model\AddressModel;
use Isotope\CoreBundle\ProductCollection\Cart\Cart;
use Isotope\CoreBundle\ProductCollection\LineItem\LineItem;
use Isotope\CoreBundle\Store\Address\AddressFormatter;
use Isotope\CoreBundle\Store\StoreManager;
use Isotope\CoreBundle\Store\Weight\Weight;
use Isotope\CoreBundle\Store\Weight\WeightUnit;
use Isotope\CoreBundle\Test\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final class ProductCollectionInsertTagTest extends TestCase
{
    public function testSubtotalWithoutCalculatedPriceReturnsZero(): void
    {
        $context = $this->createStoreContext()->setCart(new Cart('cart'));

        $storeManager = $this->createStub(StoreManager::class);
        $storeManager
            ->method('getCurrentContext')
            ->willReturn($context)
        ;

        $resolver = new ProductCollectionInsertTag(
            $storeManager,
            $this->createStub(TranslatorInterface::class),
            $this->createStub(PropertyAccessorInterface::class),
            $this->createStub(AddressFormatter::class),
        );

        $result = $resolver(new ResolvedInsertTag('cart', new ResolvedParameters(['subtotal']), []));

        $this->assertSame('0', $result->getValue());
    }

    public function testShippingAddressUsesShippingConfiguration(): void
    {
        $address = $this->createClassWithPropertiesStub(AddressModel::class);
        $cart = (new Cart('cart'))->setShippingAddress($address);
        $context = $this->createStoreContext()->setCart($cart);

        $storeManager = $this->createStub(StoreManager::class);
        $storeManager
            ->method('getCurrentContext')
            ->willReturn($context)
        ;

        $formatter = $this->createMock(AddressFormatter::class);
        $formatter
            ->expects($this->once())
            ->method('toHtml')
            ->with($this->identicalTo($address), $this->identicalTo($context->getShippingAddressConfig()))
            ->willReturn('Shipping address')
        ;

        $resolver = new ProductCollectionInsertTag(
            $storeManager,
            $this->createStub(TranslatorInterface::class),
            $this->createStub(PropertyAccessorInterface::class),
            $formatter,
        );

        $result = $resolver(new ResolvedInsertTag('cart', new ResolvedParameters(['shipping_address']), []));

        $this->assertSame('Shipping address', $result->getValue());
    }

    #[DataProvider('weightParameters')]
    public function testWeightUnitParameter(array $parameters, string $expected): void
    {
        $cart = new Cart('cart');
        $cart->add((new LineItem(LineItem::TYPE_PRODUCT, 'product', 2))->setWeight(new Weight(500, WeightUnit::Gram)));

        $context = $this->createStoreContext()->setCart($cart);

        $storeManager = $this->createStub(StoreManager::class);
        $storeManager
            ->method('getCurrentContext')
            ->willReturn($context)
        ;

        $resolver = new ProductCollectionInsertTag(
            $storeManager,
            $this->createStub(TranslatorInterface::class),
            $this->createStub(PropertyAccessorInterface::class),
            $this->createStub(AddressFormatter::class),
        );

        $result = $resolver(new ResolvedInsertTag('cart', new ResolvedParameters($parameters), []));

        $this->assertSame($expected, $result->getValue());
    }

    public static function weightParameters(): iterable
    {
        yield 'kilograms' => [['weight', 'kg'], '1'];
        yield 'grams' => [['weight', 'g'], '1000'];
        yield 'missing unit' => [['weight'], ''];
        yield 'unknown unit' => [['weight', 'unknown'], ''];
    }
}
