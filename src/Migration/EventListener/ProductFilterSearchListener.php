<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Migration\EventListener;

use Contao\StringUtil;
use Isotope\CoreBundle\Migration\Event\ModuleToElementMigrationEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
class ProductFilterSearchListener
{
    public function __invoke(ModuleToElementMigrationEvent $event): void
    {
        if ('iso_productfilter' !== $event->data['type']) {
            return;
        }

        if ([] !== StringUtil::deserialize($event->data['iso_searchFields'] ?? null, true)) {
            $event->jsonData['iso_enableSearch'] = '1';
        }
    }
}
