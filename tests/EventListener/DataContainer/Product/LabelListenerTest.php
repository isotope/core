<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Test\EventListener\DataContainer\Product;

use Codefog\HasteBundle\Formatter;
use Contao\CoreBundle\DataContainer\ValueFormatter;
use Contao\CoreBundle\Image\Studio\Studio;
use Contao\DataContainer;
use Doctrine\DBAL\Connection;
use Isotope\CoreBundle\EventListener\DataContainer\Product\LabelListener;
use Isotope\CoreBundle\Model\ProductTypeModel;
use Isotope\CoreBundle\Product\DefaultPriceFactory;
use Isotope\CoreBundle\Store\Context\StoreContextFactory;
use Isotope\CoreBundle\Test\TestCase;
use PHPUnit\Framework\Attributes\BackupGlobals;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

#[BackupGlobals(true)]
final class LabelListenerTest extends TestCase
{
    #[DataProvider('variantLayoutProvider')]
    public function testFormatsExplicitlyInheritedVariantValues(bool $grouped, string $expectedMaterial): void
    {
        $optionField = 'material:tl_iso_attribute_option.label';

        $GLOBALS['TL_DCA']['tl_iso_product']['list']['label']['fields'] = ['sku', 'name', $grouped ? 'variantFields' : $optionField];
        $GLOBALS['TL_DCA']['tl_iso_product']['list']['label']['variantFields'] = [$optionField];

        $parent = ['id' => 1, 'type' => 42, 'name' => 'Parent name', 'material' => 7, 'sku' => 'PARENT'];
        $variant = ['id' => 2, 'pid' => 1, 'type' => 0, 'name' => '', 'material' => 5, 'sku' => 'VARIANT', 'inherit' => serialize(['name', 'material'])];

        $dc = $this->createClassWithPropertiesStub(DataContainer::class, ['currentPid' => 1]);
        $dc
            ->method('getCurrentRecord')
            ->willReturnMap([[1, null, $parent]])
        ;

        $type = $this->createClassWithPropertiesStub(ProductTypeModel::class);
        $type
            ->method('getAttributes')
            ->willReturn(['name', 'material', 'sku'])
        ;
        $type
            ->method('getVariantAttributes')
            ->willReturn(['name', 'material', 'sku'])
        ;

        $adapter = $this->createAdapterStub(['findById']);
        $adapter
            ->method('findById')
            ->willReturnMap([[42, $type]])
        ;

        $resolvedVariant = array_replace($variant, ['name' => 'Parent name', 'material' => 7]);

        $valueFormatter = $this->createStub(ValueFormatter::class);
        $valueFormatter
            ->method('formatListing')
            ->willReturnMap([
                ['tl_iso_product', 'sku', $resolvedVariant, $dc, 'VARIANT'],
                ['tl_iso_product', $optionField, $resolvedVariant, $dc, 'Cotton'],
            ])
        ;

        $formatter = $this->createStub(Formatter::class);
        $formatter
            ->method('dcaLabel')
            ->willReturnMap([['tl_iso_product', 'material', 'Material']])
        ;

        $listener = new LabelListener(
            $this->createContaoFrameworkStub([ProductTypeModel::class => $adapter]),
            $this->createStub(StoreContextFactory::class),
            $this->createStub(Connection::class),
            $this->createStub(Studio::class),
            $formatter,
            $this->createStub(UrlGeneratorInterface::class),
            $this->createStub(TranslatorInterface::class),
            $this->createStub(DefaultPriceFactory::class),
            $valueFormatter,
        );

        $this->assertSame(['VARIANT', 'Parent name', $expectedMaterial], $listener($variant, '', $dc, ['VARIANT', '', $grouped ? '' : 'Linen']));
    }

    public static function variantLayoutProvider(): iterable
    {
        yield 'standalone' => [false, 'Cotton'];
        yield 'grouped' => [true, '<div style="line-height: 1.3"><strong>Material:</strong>&nbsp;Cotton</div>'];
    }
}
