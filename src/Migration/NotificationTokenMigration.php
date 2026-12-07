<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Migration;

use Contao\CoreBundle\Migration\AbstractMigration;
use Contao\CoreBundle\Migration\MigrationResult;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/**
 * Isotope 2 offered all collection fields as ##collection_*## tokens. Isotope 3
 * offers some of them under a new name, so the old tokens stayed in the texts.
 *
 * @internal
 */
class NotificationTokenMigration extends AbstractMigration
{
    private const array TOKENS = [
        '##collection_document_number##' => '##document_number##',
        '##collection_uniqid##' => '##uniqid##',
        '##collection_id##' => '##order_id##',
    ];

    private const array COLUMNS = [
        'recipients',
        'email_sender_name',
        'email_sender_address',
        'email_recipient_cc',
        'email_recipient_bcc',
        'email_replyTo',
        'email_subject',
        'email_text',
        'email_html',
        'attachment_tokens',
    ];

    private const array TYPES = ['iso_order', 'iso_order_update', 'iso_order_status_change'];

    public function __construct(private readonly Connection $connection)
    {
    }

    public function shouldRun(): bool
    {
        $schemaManager = $this->connection->createSchemaManager();

        if (!$schemaManager->tablesExist(['tl_nc_notification', 'tl_nc_message', 'tl_nc_language'])) {
            return false;
        }

        foreach ($this->getColumns() as $column) {
            foreach (array_keys(self::TOKENS) as $token) {
                $found = $this->connection->fetchOne(
                    "SELECT COUNT(*) FROM tl_nc_language WHERE $column LIKE ? AND pid IN (".$this->getMessageQuery().')',
                    ['%'.$token.'%', self::TYPES],
                    [1 => ArrayParameterType::STRING],
                );

                if ($found > 0) {
                    return true;
                }
            }
        }

        return false;
    }

    public function run(): MigrationResult
    {
        foreach ($this->getColumns() as $column) {
            foreach (self::TOKENS as $old => $new) {
                $this->connection->executeStatement(
                    "UPDATE tl_nc_language SET $column = REPLACE($column, ?, ?) WHERE pid IN (".$this->getMessageQuery().')',
                    [$old, $new, self::TYPES],
                    [2 => ArrayParameterType::STRING],
                );
            }
        }

        return $this->createResult(true);
    }

    /**
     * @return list<string>
     */
    private function getColumns(): array
    {
        $table = $this->connection->createSchemaManager()->introspectTableByUnquotedName('tl_nc_language');

        return array_values(array_filter(self::COLUMNS, $table->hasColumn(...)));
    }

    private function getMessageQuery(): string
    {
        return 'SELECT m.id FROM tl_nc_message m JOIN tl_nc_notification n ON n.id = m.pid WHERE n.type IN (?)';
    }
}
