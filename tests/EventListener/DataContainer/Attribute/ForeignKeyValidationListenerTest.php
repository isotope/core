<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Test\EventListener\DataContainer\Attribute;

use Contao\CoreBundle\DataContainer\ForeignKeyParser;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Isotope\CoreBundle\EventListener\DataContainer\Attribute\ForeignKeyValidationListener;
use Isotope\CoreBundle\Exception\InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ForeignKeyValidationListenerTest extends TestCase
{
    public function testValidatesLocalizedIdentifiers(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $connection->executeStatement('CREATE TABLE tl_options (label TEXT, "order" TEXT)');

        $listener = new ForeignKeyValidationListener($connection, new ForeignKeyParser($connection));
        $value = "tl_options.label\nen=tl_options.order";

        $this->assertSame($value, $listener($value));
    }

    public function testRejectsMalformedIdentifiersBeforeQuerying(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection
            ->expects($this->never())
            ->method('executeQuery')
        ;
        $connection
            ->expects($this->never())
            ->method('executeStatement')
        ;

        $listener = new ForeignKeyValidationListener($connection, new ForeignKeyParser($connection));

        $this->expectException(InvalidArgumentException::class);

        $listener('en=tl_options.invalid field');
    }
}
