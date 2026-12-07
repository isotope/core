<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\ProductCollection\ItemCollector;

use Isotope\CoreBundle\Product\CoreProduct;
use Isotope\CoreBundle\Product\Extension\QuantityExtension;
use Isotope\CoreBundle\Product\Extension\ShippingExtension;
use Isotope\CoreBundle\Product\ProductPriceCalculator;
use Isotope\CoreBundle\ProductCollection\AbstractProductCollection;
use Isotope\CoreBundle\ProductCollection\Cart\Cart;
use Isotope\CoreBundle\Store\Context\StoreContext;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Translation\TranslatableMessage;

#[AutoconfigureTag('isotope.item_collector', ['priority' => 100])]
class ProductCollector implements ItemCollectorInterface
{
    public function __construct(private readonly ProductPriceCalculator $priceCalculator)
    {
    }

    public function process(AbstractProductCollection $collection, AbstractProductCollection $original, StoreContext $context): void
    {
        $items = $original->getLineItems()->products();

        foreach ($items as $item) {
            $product = $item->getProduct();

            if (!$product instanceof CoreProduct) {
                continue;
            }

            $item->setError(
                'ERR.collectionItemNotAvailable',
                $product->isAvailable() ? null : new TranslatableMessage('ERR.collectionItemNotAvailable', [], 'contao_default'),
            );

            if ($collection instanceof Cart) {
                $minimum = $product->getExtension(QuantityExtension::class)?->getMinimum();

                $item->setError(
                    'ERR.productMinimumQuantity',
                    null !== $minimum && $item->getQuantity() < $minimum ? new TranslatableMessage('ERR.productMinimumQuantity', [$product->getName(), $minimum], 'contao_default') : null,
                );
            }

            $item->setPrice($this->priceCalculator->calculate($product, $item->getQuantity(), false, $context, $item->getConfiguration() ?? []));
            $item->setWeight($product->getExtension(ShippingExtension::class)?->getWeight());

            $collection->add($item);
        }
    }
}
