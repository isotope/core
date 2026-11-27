<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Test\EventListener\DataContainer\Product;

use Contao\CoreBundle\Picker\PickerBuilderInterface;
use Contao\DC_Table;
use Doctrine\DBAL\Connection;
use Isotope\CoreBundle\EventListener\DataContainer\Product\CategoryListener;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Twig\Environment;

final class CategoryListenerTest extends TestCase
{
    #[DataProvider('categoryOrders')]
    public function testCategoryOrderingTriggersVersionWhenChanged(array $pages, bool $expected): void
    {
        $connection = $this->createMock(Connection::class);
        $connection
            ->method('fetchAllKeyValue')
            ->willReturn([10 => 0, 20 => 1])
        ;
        $connection
            ->expects($this->exactly($expected ? 3 : 1))
            ->method('executeStatement')
            ->willReturn(0)
        ;

        $dc = new class extends DC_Table {
            public function __construct()
            {
            }
        };

        $dc->id = 42;
        $dc->createNewVersion = false;

        $listener = new CategoryListener(
            $connection,
            $this->createStub(Environment::class),
            $this->createStub(PickerBuilderInterface::class),
        );
        $listener->save($pages, $dc);

        $this->assertSame($expected, $dc->createNewVersion);
    }

    public static function categoryOrders(): iterable
    {
        yield 'reordered' => [[20, 10], true];
        yield 'unchanged' => [[10, 20], false];
    }
}
