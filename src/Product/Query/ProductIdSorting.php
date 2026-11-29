<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Product\Query;

use Doctrine\DBAL\Query\QueryBuilder;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * @internal preserves the configured order of product IDs
 */
#[Exclude]
final class ProductIdSorting extends Sorting
{
    /**
     * @param list<int> $ids
     */
    public function __construct(private readonly array $ids)
    {
        parent::__construct('id');
    }

    public function apply(QueryBuilder $qb): void
    {
        if ([] !== $this->ids) {
            $qb->addOrderBy('FIELD(tl_iso_product.id, '.implode(', ', array_map(intval(...), $this->ids)).')');
        }
    }
}
