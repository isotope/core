<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Test\Migration;

use Doctrine\DBAL\DriverManager;
use Isotope\CoreBundle\Migration\NotificationTokenMigration;
use PHPUnit\Framework\TestCase;

final class NotificationTokenMigrationTest extends TestCase
{
    public function testReplacesIsotope2CollectionTokens(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $connection->executeStatement('CREATE TABLE tl_nc_notification (id INTEGER PRIMARY KEY, type TEXT)');
        $connection->executeStatement('CREATE TABLE tl_nc_message (id INTEGER PRIMARY KEY, pid INTEGER)');
        $connection->executeStatement('CREATE TABLE tl_nc_language (id INTEGER PRIMARY KEY, pid INTEGER, email_subject TEXT, email_text TEXT)');

        $connection->insert('tl_nc_notification', ['id' => 1, 'type' => 'iso_order_status_change']);
        $connection->insert('tl_nc_notification', ['id' => 2, 'type' => 'core_form']);
        $connection->insert('tl_nc_message', ['id' => 10, 'pid' => 1]);
        $connection->insert('tl_nc_message', ['id' => 20, 'pid' => 2]);

        $subject = 'Order ##collection_document_number##';
        $text = "Order ##collection_document_number## (##collection_id##)\n##collection_uniqid## ##collection_total##";

        $connection->insert('tl_nc_language', ['id' => 100, 'pid' => 10, 'email_subject' => $subject, 'email_text' => $text]);
        $connection->insert('tl_nc_language', ['id' => 200, 'pid' => 20, 'email_subject' => $subject, 'email_text' => $text]);

        $migration = new NotificationTokenMigration($connection);

        try {
            $this->assertTrue($migration->shouldRun());
            $this->assertTrue($migration->run()->isSuccessful());
            $this->assertFalse($migration->shouldRun());

            $this->assertSame(
                [
                    ['email_subject' => 'Order ##document_number##', 'email_text' => "Order ##document_number## (##order_id##)\n##uniqid## ##collection_total##"],
                    ['email_subject' => $subject, 'email_text' => $text],
                ],
                $connection->fetchAllAssociative('SELECT email_subject, email_text FROM tl_nc_language ORDER BY id'),
            );
        } finally {
            $connection->close();
        }
    }
}
