<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Test\Store\Order;

use Isotope\CoreBundle\ProductCollection\Order\Order;
use Isotope\CoreBundle\ProductCollection\Order\OrderFactory;
use Isotope\CoreBundle\Store\Event\CollectOrderNotificationTokensEvent;
use Isotope\CoreBundle\Store\Order\OrderNotifier;
use Isotope\CoreBundle\Test\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Terminal42\NotificationCenterBundle\Config\ConfigLoader;
use Terminal42\NotificationCenterBundle\Config\NotificationConfig;
use Terminal42\NotificationCenterBundle\NotificationCenter;
use Terminal42\NotificationCenterBundle\Parcel\Stamp\BulkyItemsStamp;
use Terminal42\NotificationCenterBundle\Parcel\StampCollection;
use Terminal42\NotificationCenterBundle\Receipt\ReceiptCollection;

final class OrderNotifierTest extends TestCase
{
    private const string VOUCHER = '20261207/8f14e45f-ceea-467a-9575-1c8e4a6d2b9c';

    public function testRegistersTheBulkyItemsOfTheTokens(): void
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(
            CollectOrderNotificationTokensEvent::class,
            static function (CollectOrderNotificationTokensEvent $event): void {
                $event->addToken('document', self::VOUCHER);
                $event->addBulkyItemVoucher(self::VOUCHER);
            },
        );

        $orderFactory = $this->createStub(OrderFactory::class);
        $orderFactory
            ->method('loadFromId')
            ->willReturn(new Order('test', $this->createStoreContext(locale: 'de')))
        ;

        $configLoader = $this->createStub(ConfigLoader::class);
        $configLoader
            ->method('loadNotification')
            ->willReturn(NotificationConfig::fromArray(['id' => 5]))
        ;

        $notificationCenter = $this->createMock(NotificationCenter::class);
        $notificationCenter
            ->expects($this->once())
            ->method('createBasicStampsForNotification')
            ->with(5, ['custom' => 'value', 'document' => self::VOUCHER], 'de')
            ->willReturn(new StampCollection())
        ;
        $notificationCenter
            ->expects($this->once())
            ->method('sendNotificationWithStamps')
            ->with(
                5,
                $this->callback(
                    static function (StampCollection $stamps): bool {
                        self::assertSame([self::VOUCHER], $stamps->get(BulkyItemsStamp::class)?->all());

                        return true;
                    },
                ),
            )
            ->willReturn(new ReceiptCollection())
        ;

        (new OrderNotifier($dispatcher, $notificationCenter, $orderFactory, $configLoader))->sendNotification(1, 5, ['custom' => 'value']);
    }
}
