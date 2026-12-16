<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Migration\EventListener;

use Contao\StringUtil;
use Isotope\CoreBundle\Migration\Event\ModuleToElementMigrationEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
class OrderConditionListener
{
    public function __invoke(ModuleToElementMigrationEvent $event): void
    {
        if ('iso_checkout' !== $event->data['type'] || empty($event->data['iso_order_conditions'])) {
            return;
        }

        $orderConditions = StringUtil::deserialize($event->data['iso_order_conditions']);

        if (!\is_array($orderConditions)) {
            return;
        }

        foreach ($orderConditions as &$condition) {
            $step = $condition['step'];

            $condition['step'] = match (\is_string($step) ? ltrim($step, '\\') : $step) {
                'Isotope\\CheckoutStep\\BillingAddress',
                'Isotope\\CheckoutStep\\ShippingAddress' => 'address',
                'Isotope\\CheckoutStep\\ShippingMethod' => 'shipping',
                'Isotope\\CheckoutStep\\PaymentMethod' => 'payment',
                'Isotope\\CheckoutStep\\OrderInfo',
                'Isotope\\CheckoutStep\\OrderProducts' => '_summary',
                default => $step,
            };
        }

        unset($condition);

        $event->jsonData['iso_order_conditions'] = serialize($orderConditions);
    }
}
