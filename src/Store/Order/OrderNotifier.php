<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Store\Order;

use Isotope\CoreBundle\ProductCollection\Order\Order;
use Isotope\CoreBundle\ProductCollection\Order\OrderFactory;
use Isotope\CoreBundle\Store\Event\CollectOrderNotificationTokensEvent;
use Isotope\CoreBundle\Store\Exception\CollectionTypeException;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Terminal42\NotificationCenterBundle\Config\ConfigLoader;
use Terminal42\NotificationCenterBundle\Exception\Parcel\CouldNotCreateParcelException;
use Terminal42\NotificationCenterBundle\NotificationCenter;
use Terminal42\NotificationCenterBundle\Parcel\Stamp\BulkyItemsStamp;
use Terminal42\NotificationCenterBundle\Receipt\ReceiptCollection;

/**
 * @experimental
 */
class OrderNotifier
{
    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly NotificationCenter $notificationCenter,
        private readonly OrderFactory $orderFactory,
        private readonly ConfigLoader $notificationConfigLoader,
    ) {
    }

    public function sendNotification(int $orderId, int $notificationId, array $tokens = []): ReceiptCollection
    {
        $order = $this->orderFactory->loadFromId($orderId);

        if (!$order) {
            throw new CollectionTypeException(Order::getType(), null);
        }

        $event = $this->collectTokens($order, $notificationId);

        $stamps = $this->notificationCenter->createBasicStampsForNotification(
            $notificationId,
            $tokens + $event->getTokens(),
            $order->getContext()->getLocale(),
        );

        // Notification Center only attaches files that are registered on the parcel
        if ([] !== $event->getBulkyItemVouchers()) {
            $stamps = $stamps
                ->with(new BulkyItemsStamp($event->getBulkyItemVouchers()))
            ;
        }

        return $this->notificationCenter->sendNotificationWithStamps($notificationId, $stamps);
    }

    public function getTokens(Order $order, int $notificationId): array
    {
        return $this->collectTokens($order, $notificationId)->getTokens();
    }

    private function collectTokens(Order $order, int $notificationId): CollectOrderNotificationTokensEvent
    {
        $notificationConfig = $this->notificationConfigLoader->loadNotification($notificationId);

        if (!$notificationConfig) {
            throw CouldNotCreateParcelException::becauseOfNonExistentNotification($notificationId);
        }

        $event = new CollectOrderNotificationTokensEvent($order, $notificationConfig);

        $this->eventDispatcher->dispatch($event);

        return $event;
    }
}
