<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Test\Store\EventListener;

use Isotope\CoreBundle\Document\DocumentInterface;
use Isotope\CoreBundle\Model\DocumentModel;
use Isotope\CoreBundle\ModelType\DocumentRegistry;
use Isotope\CoreBundle\ProductCollection\Order\Order;
use Isotope\CoreBundle\Store\Document\OrderDocument;
use Isotope\CoreBundle\Store\DocumentManager;
use Isotope\CoreBundle\Store\Event\CollectOrderNotificationTokensEvent;
use Isotope\CoreBundle\Store\EventListener\DocumentNotificationTokensListener;
use Isotope\CoreBundle\Test\TestCase;
use Symfony\Component\Translation\Translator;
use Symfony\Contracts\Translation\TranslatorInterface;
use Terminal42\NotificationCenterBundle\BulkyItem\BulkyItemStorage;
use Terminal42\NotificationCenterBundle\BulkyItem\FileItem;
use Terminal42\NotificationCenterBundle\Config\NotificationConfig;
use Terminal42\NotificationCenterBundle\NotificationCenter;

final class DocumentNotificationTokensListenerTest extends TestCase
{
    private FileItem|null $storedItem = null;

    public function testAttachesTheExistingDocumentAsPdf(): void
    {
        $documentManager = $this->createMock(DocumentManager::class);
        $documentManager
            ->expects($this->once())
            ->method('findForOrder')
            ->with(42, 3)
            ->willReturn(new OrderDocument('INV-0007', new \DateTimeImmutable(), 'invoice_INV-0007', 'text/html', '<html><body><h1>Invoice</h1></body></html>'))
        ;
        $documentManager
            ->expects($this->never())
            ->method('create')
        ;

        $event = $this->createEvent(3);
        $this->createListener($documentManager, $this->createStub(TranslatorInterface::class))($event);

        $this->assertSame(['document' => 'voucher'], $event->getTokens());
        $this->assertSame(['voucher'], $event->getBulkyItemVouchers());
        $this->assertSame('invoice_INV-0007.pdf', $this->storedItem->getName());
        $this->assertSame('application/pdf', $this->storedItem->getMimeType());
        $this->assertStringStartsWith('%PDF-', (string) stream_get_contents($this->storedItem->getContents()));
    }

    public function testCreatesTheDocumentInTheLanguageOfTheOrder(): void
    {
        $translator = new Translator('de');

        $documentManager = $this->createMock(DocumentManager::class);
        $documentManager
            ->method('findForOrder')
            ->willReturn(null)
        ;
        $documentManager
            ->expects($this->once())
            ->method('create')
            ->willReturnCallback(
                static function () use ($translator): OrderDocument {
                    self::assertSame('en', $translator->getLocale());

                    return new OrderDocument('INV-0008', new \DateTimeImmutable(), 'invoice.pdf', 'application/pdf', '%PDF-1.7');
                },
            )
        ;

        $event = $this->createEvent(3);
        $this->createListener($documentManager, $translator)($event);

        $this->assertSame('de', $translator->getLocale());
        $this->assertSame('invoice.pdf', $this->storedItem->getName());
        $this->assertSame('%PDF-1.7', stream_get_contents($this->storedItem->getContents()));
    }

    public function testIgnoresNotificationsWithoutDocument(): void
    {
        $documentManager = $this->createMock(DocumentManager::class);
        $documentManager
            ->expects($this->never())
            ->method('findForOrder')
        ;

        $event = $this->createEvent(0);
        $this->createListener($documentManager, $this->createStub(TranslatorInterface::class))($event);

        $this->assertSame([], $event->getTokens());
        $this->assertSame([], $event->getBulkyItemVouchers());
    }

    private function createEvent(int $documentId): CollectOrderNotificationTokensEvent
    {
        $order = new Order('test', $this->createStoreContext());
        $order->setId(42);

        return new CollectOrderNotificationTokensEvent($order, NotificationConfig::fromArray(['iso_document' => $documentId]));
    }

    private function createListener(DocumentManager $documentManager, TranslatorInterface $translator): DocumentNotificationTokensListener
    {
        $documentAdapter = $this->createAdapterStub(['findById']);
        $documentAdapter
            ->method('findById')
            ->willReturn($this->createClassWithPropertiesStub(DocumentModel::class, ['id' => 3]))
        ;

        $registry = $this->createStub(DocumentRegistry::class);
        $registry
            ->method('get')
            ->willReturn($this->createStub(DocumentInterface::class))
        ;

        $storage = $this->createStub(BulkyItemStorage::class);
        $storage
            ->method('store')
            ->willReturnCallback(
                function (FileItem $item): string {
                    $this->storedItem = $item;

                    return 'voucher';
                },
            )
        ;

        $notificationCenter = $this->createStub(NotificationCenter::class);
        $notificationCenter
            ->method('getBulkyItemStorage')
            ->willReturn($storage)
        ;

        return new DocumentNotificationTokensListener(
            $this->createContaoFrameworkStub([DocumentModel::class => $documentAdapter]),
            $registry,
            $documentManager,
            $notificationCenter,
            $translator,
            \dirname(__DIR__, 3),
            \dirname(__DIR__, 3).'/public',
        );
    }
}
