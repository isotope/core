<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\EventListener\DataContainer\Attribute;

use Contao\CoreBundle\DataContainer\ForeignKeyParser;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Isotope\CoreBundle\Exception\InvalidArgumentException;

/**
 * Validate language-dependent table and field of foreignKey.
 */
#[AsCallback('tl_iso_attribute', 'fields.foreignKey.save')]
class ForeignKeyValidationListener
{
    public function __construct(
        private readonly Connection $connection,
        private readonly ForeignKeyParser $foreignKeyParser,
    ) {
    }

    public function __invoke(string $value): string
    {
        if ('' === $value) {
            return $value;
        }

        $lines = StringUtil::trimsplit('@\r\n|\n|\r@', $value);

        foreach ($lines as $foreignKey) {
            if (empty($foreignKey) || str_starts_with((string) $foreignKey, '#')) {
                continue;
            }

            if (preg_match('/^([a-z]{2}(-[A-Z]{2})?)=(.+)$/', (string) $foreignKey, $matches)) {
                $foreignKey = $matches[3];
            }

            $this->validate($foreignKey);
        }

        return $value;
    }

    private function validate(string $foreignKey): void
    {
        try {
            $expression = $this->foreignKeyParser->parse($foreignKey);
        } catch (\InvalidArgumentException $e) {
            throw new InvalidArgumentException('Enter a database table and field in the form table.field.', previous: $e);
        }

        if (null !== $expression->getKey() || null === $expression->getColumnName()) {
            throw new InvalidArgumentException('Enter a database table and field in the form table.field.');
        }

        $table = $this->connection->quoteSingleIdentifier($expression->getTableName());
        $field = $expression->getColumnExpression();

        $this->connection->executeQuery("SELECT $field FROM $table WHERE 1=0");
    }
}
