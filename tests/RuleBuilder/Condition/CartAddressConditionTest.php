<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Test\RuleBuilder\Condition;

use Contao\CoreBundle\Intl\Countries;
use Isotope\CoreBundle\Intl\Subdivisions;
use Isotope\CoreBundle\Model\AddressModel;
use Isotope\CoreBundle\ProductCollection\Cart\Cart;
use Isotope\CoreBundle\RuleBuilder\Condition\CartAddressCondition;
use Isotope\CoreBundle\Test\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Contracts\Translation\TranslatorInterface;

final class CartAddressConditionTest extends TestCase
{
    #[DataProvider('addressFallbackProvider')]
    public function testCountryFallback(string $type, string|null $billingCountry, string|null $shippingCountry, string $expectedCountry): void
    {
        $context = $this->createStoreContext()
            ->setDefaultBillingAddress($this->createClassWithPropertiesStub(AddressModel::class, ['country' => 'ch']))
            ->setDefaultShippingAddress($this->createClassWithPropertiesStub(AddressModel::class, ['country' => 'de']))
        ;

        $cart = (new Cart($context->getIdentifier()))
            ->setBillingAddress(null === $billingCountry ? null : $this->createClassWithPropertiesStub(AddressModel::class, ['country' => $billingCountry]))
            ->setShippingAddress(null === $shippingCountry ? null : $this->createClassWithPropertiesStub(AddressModel::class, ['country' => $shippingCountry]))
        ;

        $context->setCart($cart);

        $condition = new CartAddressCondition(
            $this->createStub(TranslatorInterface::class),
            $this->createStub(Countries::class),
            $this->createStub(Subdivisions::class),
            $type,
            [$expectedCountry],
            null,
            null,
            '',
        );

        $this->assertTrue($condition->isApplicable($context));
    }

    public static function addressFallbackProvider(): iterable
    {
        yield 'default billing country' => ['billing', null, null, 'ch'];
        yield 'selected billing country' => ['billing', 'fr', null, 'fr'];
        yield 'default shipping country' => ['shipping', null, null, 'de'];
        yield 'shipping falls back to selected billing country' => ['shipping', 'fr', null, 'fr'];
        yield 'selected shipping country' => ['shipping', 'fr', 'it', 'it'];
    }

    #[DataProvider('subdivisionProvider')]
    public function testSubdivisionRestriction(string $subdivision, array|null $allowed, bool $expected): void
    {
        $address = $this->createClassWithPropertiesStub(AddressModel::class, [
            'country' => 'ch',
            'subdivision' => $subdivision,
        ]);

        $context = $this->createStoreContext()->setDefaultBillingAddress($address);

        $condition = new CartAddressCondition(
            $this->createStub(TranslatorInterface::class),
            $this->createStub(Countries::class),
            $this->createStub(Subdivisions::class),
            'billing',
            ['ch'],
            $allowed,
            null,
            '',
        );

        $this->assertSame($expected, $condition->isApplicable($context));
    }

    public static function subdivisionProvider(): iterable
    {
        yield 'matching subdivision' => ['CH-ZH', ['CH-ZH'], true];
        yield 'different subdivision' => ['CH-BE', ['CH-ZH'], false];
        yield 'missing subdivision' => ['', ['CH-ZH'], false];
        yield 'unrestricted subdivision' => ['CH-BE', null, true];
    }
}
