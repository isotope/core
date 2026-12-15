<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Test\EventListener\DataContainer\Product;

use Codefog\HasteBundle\Formatter;
use Contao\CoreBundle\DataContainer\PaletteBuilder;
use Contao\Input;
use Contao\System;
use Doctrine\DBAL\Connection;
use Isotope\CoreBundle\Attribute\AttributeRegistry;
use Isotope\CoreBundle\DataContainer\ProductData;
use Isotope\CoreBundle\EventListener\DataContainer\Product\AttributeListener;
use Isotope\CoreBundle\Model\ProductTypeModel;
use Isotope\CoreBundle\Test\TestCase;
use PHPUnit\Framework\Attributes\BackupGlobals;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

#[BackupGlobals(true)]
final class AttributeListenerTest extends TestCase
{
    #[DataProvider('productPaletteProvider')]
    public function testRebuildsProductTypeSubpalettes(array $enabled, array $values, string $action, array $post, string $expected): void
    {
        $GLOBALS['TL_DCA']['tl_iso_product'] = [
            'palettes' => [
                '__selector__' => ['protected', 'delivery'],
                'default' => '{general_legend},name',
            ],
            'subpalettes' => ['protected' => 'groups', 'delivery_0' => 'deliveryNotes'],
            'fields' => [
                'name' => ['inputType' => 'text'],
                'protected' => ['inputType' => 'checkbox'],
                'groups' => ['inputType' => 'checkbox'],
                'delivery' => ['inputType' => 'select'],
                'deliveryNotes' => ['inputType' => 'text'],
            ],
        ];

        $dc = $this->createStub(ProductData::class);
        $record = ['id' => 1, 'pid' => 0, 'type' => 42] + $values;

        $dc
            ->method('getCurrentRecord')
            ->willReturn($record)
        ;

        $type = $this->createClassWithPropertiesStub(ProductTypeModel::class, [
            'attributes' => [
                'name' => ['legend' => 'general_legend', 'position' => 0],
                'protected' => ['legend' => 'expert_legend', 'position' => 1],
                'delivery' => ['legend' => 'expert_legend', 'position' => 2],
            ],
        ]);
        $type
            ->method('getAttributes')
            ->willReturn($enabled)
        ;

        $typeAdapter = $this->createAdapterStub(['findById']);
        $typeAdapter
            ->method('findById')
            ->willReturnMap([[42, $type]])
        ;

        $input = $this->createAdapterStub(['get', 'post']);
        $input
            ->method('get')
            ->willReturnMap([['act', $action]])
        ;
        $input
            ->method('post')
            ->willReturnCallback(static fn (string $field) => $post[$field] ?? null)
        ;

        $framework = $this->createContaoFrameworkStub([
            Input::class => $input,
            ProductTypeModel::class => $typeAdapter,
            System::class => $this->createAdapterStub([]),
        ]);

        $requestStack = new RequestStack();
        $connection = $this->createStub(Connection::class);

        $listener = new AttributeListener($framework, $this->createStub(AttributeRegistry::class), $requestStack, $connection, $this->createStub(Formatter::class));
        $GLOBALS['TL_DCA']['tl_iso_product']['config']['onpalette_callback'][] = $listener->buildPaletteForProductType(...);

        $builder = new PaletteBuilder($framework, $requestStack, $this->createStub(Security::class), $connection);

        $this->assertSame($expected, $builder->getPalette('tl_iso_product', 1, $dc));
    }

    public static function productPaletteProvider(): iterable
    {
        $fields = ['name', 'protected'];
        $closed = '{general_legend},name;{expert_legend},protected';
        $open = $closed.',[protected],groups,[EOF]';

        yield 'AJAX after enabling protection' => [$fields, ['protected' => true], 'edit', ['action' => 'toggleSubpalette', 'load' => '1'], $open];
        yield 'unprotected product' => [$fields, ['protected' => false], 'edit', [], $closed];
        yield 'protection disabled in product type' => [['name'], ['protected' => true], 'edit', [], '{general_legend},name'];
        yield 'submitted protection' => [$fields, ['protected' => false], 'edit', ['FORM_SUBMIT' => 'tl_iso_product', 'protected' => '1'], $open];
        yield 'submitted unchecked protection' => [$fields, ['protected' => true], 'edit', ['FORM_SUBMIT' => 'tl_iso_product', 'protected' => ''], $closed];
        yield 'submitted protection in edit all' => [$fields, ['protected' => false], 'editAll', ['FORM_SUBMIT' => 'tl_iso_product', 'protected_1' => '1'], $open];
        yield 'checkbox and select subpalettes' => [['name', 'protected', 'delivery'], ['protected' => true, 'delivery' => 'standard'], 'edit', ['FORM_SUBMIT' => 'tl_iso_product', 'delivery' => '0'], $open.',delivery,[delivery],deliveryNotes,[EOF]'];
        yield 'selector value from another form is ignored' => [$fields, ['protected' => true], 'edit', ['FORM_SUBMIT' => 'tl_other', 'protected' => ''], $open];
    }
}
