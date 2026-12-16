<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\EventListener\DataContainer\ProductCollection;

use Contao\CoreBundle\DataContainer\DataContainerOperation;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Isotope\CoreBundle\Controller\Backend\OrderShowController;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class OrderShowListener
{
    public function __construct(private readonly UrlGeneratorInterface $urlGenerator)
    {
    }

    #[AsCallback('tl_iso_product_collection', 'list.operations.show.button')]
    public function show(DataContainerOperation $operation): void
    {
        $operation->setUrl($this->urlGenerator->generate(OrderShowController::class, ['id' => $operation->getRecord()['id']]));
    }
}
