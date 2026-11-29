<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Controller\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Exception\PageNotFoundException;
use Contao\CoreBundle\Exception\PageOutOfRangeException;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Pagination\PaginationConfig;
use Contao\CoreBundle\Pagination\PaginationFactoryInterface;
use Contao\CoreBundle\Pagination\PaginationInterface;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Isotope\CoreBundle\Model\RelatedProductModel;
use Isotope\CoreBundle\Product\CoreProduct;
use Isotope\CoreBundle\Product\DataCollector\ProductDto;
use Isotope\CoreBundle\Product\DataCollector\ProductDtoCollection;
use Isotope\CoreBundle\Product\Finder\ProductFinderFactory;
use Isotope\CoreBundle\Product\Product;
use Isotope\CoreBundle\Product\ProductBuilder;
use Isotope\CoreBundle\Product\ProductCollection;
use Isotope\CoreBundle\Product\Query\Filter\EqualFilter;
use Isotope\CoreBundle\Product\Query\ProductIdSorting;
use Isotope\CoreBundle\Product\Query\ProductQueryFactory;
use Isotope\CoreBundle\Product\Query\Sorting;
use Isotope\CoreBundle\Product\Render\ListView;
use Isotope\CoreBundle\Util\StringUtil;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[AsContentElement('iso_relatedproducts', category: 'isotope')]
class RelatedProductsController extends AbstractContentElementController
{
    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly ProductFinderFactory $finderFactory,
        private readonly ProductQueryFactory $queryFactory,
        private readonly ProductBuilder $productBuilder,
        private readonly PaginationFactoryInterface $paginationFactory,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        $categories = StringUtil::csv($model->iso_related_categories, intval(...));
        $product = $request->attributes->get('_content');

        if (!$product instanceof CoreProduct || !$categories) {
            return new Response();
        }

        [$products, $pagination] = $this->findProducts($this->getRelatedIds($product, $categories), $model, $request);

        if ($model->iso_hide_empty && $products->isEmpty()) {
            return new Response('');
        }

        $this->tagResponse($products);

        $template->pagination = $pagination;
        $template->products = $products;
        $template->view = ListView::createFromContent($model);

        return $template->getResponse();
    }

    /**
     * @return list<int>
     */
    private function getRelatedIds(CoreProduct $product, array $categories): array
    {
        $productIds = [];

        $relatedProducts = $this->framework->getAdapter(RelatedProductModel::class)->findByProductAndCategories($product, $categories);

        if (null !== $relatedProducts) {
            foreach ($relatedProducts as $category) {
                $ids = StringUtil::csv($category->products, intval(...));

                if (\is_array($ids) && 0 !== \count($ids)) {
                    $productIds = array_unique(array_merge($productIds, $ids));
                }
            }
        }

        return array_values($productIds);
    }

    /**
     * @param list<int> $ids
     *
     * @return array{ProductCollection, PaginationInterface|null}
     */
    private function findProducts(array $ids, ContentModel $model, Request $request): array
    {
        if ([] === $ids) {
            return [new ProductCollection(), null];
        }

        $sortings = $model->iso_listingSortField ? [new Sorting($model->iso_listingSortField, 'DESC' === $model->iso_listingSortDirection)] : [];

        $baseFilters = $model->iso_filterQuery ? $this->queryFactory->parseFilters($model->iso_filterQuery) : [];
        $baseFilters[] = new EqualFilter('id', implode('|', $ids));

        $finder = $this->finderFactory->create(
            $request->getLocale(),
            $baseFilters,
            [...$sortings, new ProductIdSorting($ids)],
        )->withVariants();

        $pagination = $this->createPagination($model, $request, $finder->count());
        [$offset, $end] = $pagination->getIndexRange();
        $pageIds = $end > $offset ? $finder->findIds($end - $offset, $offset) : [];

        if ([] === $pageIds) {
            return [new ProductCollection(), $pagination];
        }

        $dtos = new ProductDtoCollection(array_map(
            static fn (int|string $id) => new ProductDto('tl_iso_product.'.$id),
            $pageIds,
        ));

        $products = $this->productBuilder
            ->build($dtos, $this->getStoreContext())
            ->filter(static fn (Product $product) => $product instanceof CoreProduct && $product->isAvailable())
        ;

        return [$products, $pagination];
    }

    private function createPagination(ContentModel $model, Request $request, int $total): PaginationInterface
    {
        if ($model->numberOfItems > 0) {
            $total = min($total, (int) $model->numberOfItems);
        }

        $perPage = (int) $model->perPage;
        $paginate = $perPage > 0 && $total > $perPage;
        $config = (new PaginationConfig('_p'.$model->id, $total, $paginate ? $perPage : $total))->withRequest($request);

        try {
            return $this->paginationFactory->create($paginate ? $config : $config->withCurrentPage(1));
        } catch (PageOutOfRangeException $e) {
            throw new PageNotFoundException('Page not found: '.$request->getRequestUri(), previous: $e);
        }
    }
}
