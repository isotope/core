<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Controller\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController as CoreContentElementController;
use Contao\CoreBundle\Exception\ResponseException;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\PageModel;
use Doctrine\DBAL\Connection;
use Isotope\CoreBundle\Product\Category\CategoryFinder;
use Isotope\CoreBundle\Product\Category\CategoryScope;
use Isotope\CoreBundle\Product\CoreProduct;
use Isotope\CoreBundle\Product\Exception\InvalidCategoryScopeException;
use Isotope\CoreBundle\Product\Product;
use Isotope\CoreBundle\Product\Query\ProductQuery;
use Isotope\CoreBundle\Product\Query\ProductQueryFactory;
use Isotope\CoreBundle\ProductCollection\AbstractProductCollection;
use Isotope\CoreBundle\ProductCollection\ProductCollectionRenderer;
use Isotope\CoreBundle\Store\Context\StoreContext;
use Isotope\CoreBundle\Store\StoreManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;

/**
 * @experimental
 */
abstract class AbstractContentElementController extends CoreContentElementController
{
    #[\Override]
    public function __invoke(Request $request, ContentModel $model, string $section, array|null $classes = null): Response
    {
        $fragmentId = $this->getFragmentId($model->row());
        $isFragmentRequest = $request->isXmlHttpRequest() && $request->headers->has('Isotope-Fragment');
        $isCurrentFragment = $request->headers->get('Isotope-Fragment') === $fragmentId;

        if ($isFragmentRequest && !$isCurrentFragment) {
            return new Response();
        }

        $response = parent::__invoke($request, $model, $section, $classes);

        if ($isFragmentRequest && $isCurrentFragment) {
            $response->setVary('Isotope-Fragment', false);

            throw new ResponseException($response);
        }

        return $response;
    }

    #[\Override]
    public static function getSubscribedServices(): array
    {
        $services = parent::getSubscribedServices();
        $services[StoreManager::class] = StoreManager::class;
        $services[ProductQueryFactory::class] = ProductQueryFactory::class;
        $services[ProductCollectionRenderer::class] = ProductCollectionRenderer::class;
        $services[CategoryFinder::class] = CategoryFinder::class;
        $services[Connection::class] = Connection::class;
        $services[RequestStack::class] = RequestStack::class;

        return $services;
    }

    #[\Override]
    protected function addDefaultDataToTemplate(FragmentTemplate $template, array $modelData = [], string $section = 'main', array $classes = [], array $properties = [], bool $asEditorView = false, array $nestedFragments = []): void
    {
        parent::addDefaultDataToTemplate($template, $modelData, $section, $classes, $properties, $asEditorView);

        $template->fragment_id = $this->getFragmentId($modelData);
    }

    #[\Override]
    protected function tagResponse(array|object|string|null $tags): void
    {
        if ($tags instanceof Product) {
            $tags = $tags->getIdentifier();
        } elseif (is_iterable($tags)) {
            $identifiers = [];

            foreach ($tags as $k => $v) {
                if ($v instanceof Product) {
                    $identifiers[$k] = $v->getIdentifier();
                } else {
                    $identifiers[$k] = $v;
                }
            }

            $tags = $identifiers;
        }

        parent::tagResponse($tags);
    }

    protected function getProductQuery(Request $request): ProductQuery|null
    {
        /** @var ProductQueryFactory $factory */
        $factory = $this->container->get(ProductQueryFactory::class);

        return $factory->getCurrent($request);
    }

    protected function getFragmentId(array $modelData): string
    {
        return 'cte'.($modelData['id'] ?? '-'.hash('xxh3', serialize($modelData)));
    }

    protected function getStoreContext(): StoreContext
    {
        /** @var StoreManager $storeManager */
        $storeManager = $this->container->get(StoreManager::class);

        return $storeManager->getCurrentContext();
    }

    protected function addCollectionToTemplate(FragmentTemplate $template, AbstractProductCollection $collection, StoreContext $context, int|null $galleryId = null): void
    {
        $this->container
            ->get(ProductCollectionRenderer::class)
            ->addToTemplate($template, $collection, $context, $galleryId)
        ;
    }

    /**
     * @return array<int>
     */
    protected function getCategories(ContentModel $model, Request $request): array
    {
        $product = $request->attributes->get('_content');

        if ($model->defineRoot && $model->rootPage > 0) {
            $pageModel = $this->getContaoAdapter(PageModel::class)->findWithDetails($model->rootPage);
        } else {
            $pageModel = $this->getPageModel();
        }

        if (null === $pageModel && $this->isBackendScope($request)) {
            // Inline previews get their article context from the main backend request.
            $query = $this->container->get(RequestStack::class)->getMainRequest()?->query;

            if ('article' === $query?->get('do') && 'tl_content' === $query->get('table')) {
                /** @var Connection $connection */
                $connection = $this->container->get(Connection::class);
                $pageId = $connection->fetchOne('SELECT pid FROM tl_article WHERE id=?', [$query->getInt('id')]);

                if (false !== $pageId) {
                    $pageModel = $this->getContaoAdapter(PageModel::class)->findWithDetails($pageId);
                }
            }

            if (null === $pageModel) {
                return [];
            }
        }

        /** @var CategoryFinder $categoryFinder */
        $categoryFinder = $this->container->get(CategoryFinder::class);

        try {
            return $categoryFinder->getIds(
                CategoryScope::tryFrom((string) $model->iso_category_scope) ?? $model->iso_category_scope,
                $pageModel,
                $product instanceof CoreProduct ? $product : null,
            );
        } catch (InvalidCategoryScopeException $e) {
            throw $e->setContentModel($model);
        }
    }
}
