<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\EventListener\DataContainer\Content;

trait DcaLabelTrait
{
    private function getDcaLabel(string $name, array $config): string
    {
        if (!\is_array($config['label'] ?? null) || !isset($config['label'][0])) {
            return $name;
        }

        return \sprintf(
            '%s [%s]',
            $config['label'][0],
            $name,
        );
    }
}
