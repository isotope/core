<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Test\DataContainer;

use Contao\BackendUser;
use Contao\System;
use Isotope\CoreBundle\DataContainer\ProductData;
use Isotope\CoreBundle\Test\TestCase;
use PHPUnit\Framework\Attributes\BackupGlobals;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;

#[BackupGlobals(true)]
final class ProductDataTest extends TestCase
{
    #[DataProvider('componentProvider')]
    public function testSelectsTheTemplate(string $component, string $template): void
    {
        $GLOBALS['TL_DCA']['tl_iso_product'] = [];

        $twig = $this->createMock(Environment::class);
        $twig
            ->expects($this->once())
            ->method('render')
            ->with($template)
            ->willReturn('buffer')
        ;

        $container = $this->getContainerWithContaoConfiguration();
        $container->set('twig', $twig);
        $container->set('request_stack', new RequestStack([new Request()]));
        $container->set('security.token_storage', $this->createTokenStorageStub(BackendUser::class));

        System::setContainer($container);

        $dc = (new \ReflectionClass(ProductData::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty(ProductData::class, 'strTable'))->setValue($dc, 'tl_iso_product');

        $this->assertSame('buffer', (new \ReflectionMethod(ProductData::class, 'render'))->invoke($dc, $component, []));
    }

    public static function componentProvider(): iterable
    {
        yield 'product form' => ['edit/single', '@Contao/backend/data_container/productdata/edit/single.html.twig'];
        yield 'product list' => ['view/list', '@Contao/backend/data_container/productdata/view/list.html.twig'];
        yield 'core component' => ['edit/ajax', '@Contao/backend/data_container/table/edit/ajax.html.twig'];
    }
}
