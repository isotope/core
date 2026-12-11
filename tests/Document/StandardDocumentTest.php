<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Test\Document;

use Isotope\CoreBundle\Document\StandardDocument;
use Isotope\CoreBundle\ProductCollection\Order\Order;
use Isotope\CoreBundle\ProductCollection\ProductCollectionRenderer;
use Isotope\CoreBundle\Store\Document\NumberFormat;
use Isotope\CoreBundle\Test\TestCase;
use Psr\Container\ContainerInterface;

final class StandardDocumentTest extends TestCase
{
    public function testReplacesTokensInTheTitles(): void
    {
        $order = $this->createStub(Order::class);
        $order
            ->method('getDocumentNumber')
            ->willReturn('ORD-0042')
        ;
        $order
            ->method('getContext')
            ->willReturn($this->createStoreContext())
        ;

        $renderer = $this->createMock(ProductCollectionRenderer::class);
        $renderer
            ->expects($this->once())
            ->method('renderCollection')
            ->with(
                '@Contao/isotope/document/standard.html.twig',
                $this->callback(
                    static function (array $context): bool {
                        self::assertSame('Invoice for order ORD-0042', $context['document_title']);
                        self::assertSame('invoice_INV-0007', $context['file_title']);

                        return true;
                    },
                ),
            )
            ->willReturn('<html></html>')
        ;

        $container = $this->createStub(ContainerInterface::class);
        $container
            ->method('get')
            ->willReturn($renderer)
        ;

        $document = new StandardDocument(1, 'invoice_##document_number##', new NumberFormat('INV-', 4), '@Contao/isotope/document/standard.html.twig');
        $document->setDocumentTitle('Invoice for order ##collection_document_number##');
        $document->setContainer($container);

        $file = $document->createFile($order, 'INV-0007', new \DateTimeImmutable());

        $this->assertSame('invoice_INV-0007', $file->getFilename());
        $this->assertSame('<html></html>', $file->getContents());
    }
}
