<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Test\Migration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\AbstractSchemaManager;
use Doctrine\DBAL\Schema\Table;
use Isotope\CoreBundle\Migration\OrderstatusMigration;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

final class OrderstatusMigrationTest extends TestCase
{
    public function testCreatesUniqueAliasesThatFitTheColumn(): void
    {
        $connection = $this->stubConnection([
            ['id' => 1, 'name' => 'Pending'],
            ['id' => 2, 'name' => 'Reservation confirmed &#40;course, tickets, workshops&#41;'],
            ['id' => 3, 'name' => 'Reservation confirmed &#40;course, tickets, parties&#41;'],
            ['id' => 4, 'name' => 'Pending'],
            ['id' => 5, 'name' => ''],
            ['id' => 6, 'name' => 'Status 7'],
            ['id' => 7, 'name' => str_repeat('é', 33)],
            ['id' => 8, 'name' => str_repeat('é', 34)],
        ]);

        $aliases = [];

        $connection
            ->method('update')
            ->willReturnCallback(
                static function (string $table, array $data, array $criteria) use (&$aliases): int {
                    $aliases[$criteria['id']] = $data['alias'];

                    return 1;
                },
            )
        ;

        $this->assertTrue((new OrderstatusMigration($connection))->run()->isSuccessful());

        $this->assertSame(
            [
                1 => 'pending',
                2 => 'reservation-confirmed-course-tic',
                3 => 'reservation-confirmed-course-t-2',
                4 => 'pending-2',
                5 => 'status-5',
                6 => 'status-7',
                7 => str_repeat('é', 32),
                8 => str_repeat('é', 30).'-2',
            ],
            $aliases,
        );
    }

    public function testComparesThePaidFlagAsString(): void
    {
        $connection = $this->stubConnection([['id' => 1, 'name' => 'Paid']]);
        $statements = [];

        $connection
            ->method('executeStatement')
            ->willReturnCallback(
                static function (string $sql) use (&$statements): int {
                    $statements[] = $sql;

                    return 0;
                },
            )
        ;

        (new OrderstatusMigration($connection))->run();

        // paid is a char(1) column with '' for false, which strict SQL modes reject in a numeric comparison
        $this->assertContains(
            "UPDATE tl_iso_product_collection SET transaction_status='paid' WHERE type='order' AND order_status IN (SELECT alias FROM tl_iso_orderstatus WHERE type='order' AND paid='1')",
            $statements,
        );
    }

    /**
     * An Isotope 2 database: order statuses without alias and orders without transaction and delivery status.
     */
    private function stubConnection(array $statuses): Connection&Stub
    {
        $status = new Table('tl_iso_orderstatus');
        $status->addColumn('id', 'integer');
        $status->addColumn('name', 'string');
        $status->addColumn('sorting', 'integer');
        $status->addColumn('paid', 'string');

        $collection = new Table('tl_iso_product_collection');
        $collection->addColumn('order_status', 'string');

        $schema = $this->createStub(AbstractSchemaManager::class);
        $schema
            ->method('tableExists')
            ->willReturnCallback(static fn (string $table): bool => \in_array($table, ['tl_iso_orderstatus', 'tl_iso_product_collection'], true))
        ;
        $schema
            ->method('introspectTableByUnquotedName')
            ->willReturnCallback(static fn (string $table): Table => 'tl_iso_orderstatus' === $table ? $status : $collection)
        ;

        $connection = $this->createStub(Connection::class);
        $connection
            ->method('createSchemaManager')
            ->willReturn($schema)
        ;
        $connection
            ->method('fetchAllAssociative')
            ->willReturn($statuses)
        ;
        $connection
            ->method('fetchFirstColumn')
            ->willReturn(['order', 'transaction', 'delivery'])
        ;

        return $connection;
    }
}
