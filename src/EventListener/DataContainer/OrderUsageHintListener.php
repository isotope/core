<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Contao\Message;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;

#[AsCallback('tl_iso_orderstatus', 'config.onload')]
#[AsCallback('tl_iso_payment', 'config.onload')]
#[AsCallback('tl_iso_shipping', 'config.onload')]
class OrderUsageHintListener
{
    public function __construct(
        private readonly Connection $connection,
        private readonly RequestStack $requestStack,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function __invoke(DataContainer $dc): void
    {
        $request = $this->requestStack->getCurrentRequest();

        if (!$request?->isMethodSafe() || 'edit' !== $request->query->get('act') || $dc->id <= 0) {
            return;
        }

        $table = $dc->table;
        $usage = $this->findOrderUsage($table, (int) $dc->id);

        if (false === $usage) {
            return;
        }

        $key = $table.'.orderUsageHint';

        if ('tl_iso_orderstatus' === $table) {
            $key .= '.'.$usage;
        }

        Message::addInfo($this->translator->trans($key, [], 'contao_'.$table));
    }

    private function findOrderUsage(string $table, int $id): false|int|string
    {
        return match ($table) {
            'tl_iso_orderstatus' => $this->connection->fetchOne(
                <<<'SQL'
                    SELECT s.type
                    FROM tl_iso_orderstatus s
                    INNER JOIN tl_iso_product_collection o ON o.type='order' AND o.locked IS NOT NULL AND (
                        (s.type='order' AND o.order_status=s.alias)
                        OR (s.type='transaction' AND o.transaction_status=s.alias)
                        OR (s.type='delivery' AND o.delivery_status=s.alias)
                    )
                    WHERE s.id=? AND s.alias<>''
                    LIMIT 1
                    SQL,
                [$id],
            ),
            'tl_iso_payment' => $this->connection->fetchOne(
                <<<'SQL'
                    SELECT 1 FROM tl_iso_product_collection WHERE type='order' AND locked IS NOT NULL AND payment_id=?
                    UNION ALL
                    SELECT 1
                    FROM tl_iso_order_transaction t
                    INNER JOIN tl_iso_product_collection o ON o.id=t.pid
                    WHERE o.type='order' AND o.locked IS NOT NULL AND t.payment_id=?
                    LIMIT 1
                    SQL,
                [$id, $id],
            ),
            'tl_iso_shipping' => $this->connection->fetchOne(
                "SELECT 1 FROM tl_iso_product_collection WHERE type='order' AND locked IS NOT NULL AND shipping_id=? LIMIT 1",
                [$id],
            ),
            default => false,
        };
    }
}
