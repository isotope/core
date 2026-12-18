<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Store\EventListener;

use Contao\CoreBundle\Framework\ContaoFramework;
use Dompdf\Dompdf;
use Dompdf\Options;
use Isotope\CoreBundle\Model\DocumentModel;
use Isotope\CoreBundle\ModelType\DocumentRegistry;
use Isotope\CoreBundle\Store\Document\OrderDocument;
use Isotope\CoreBundle\Store\DocumentManager;
use Isotope\CoreBundle\Store\Event\CollectOrderNotificationTokensEvent;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Terminal42\NotificationCenterBundle\BulkyItem\FileItem;
use Terminal42\NotificationCenterBundle\NotificationCenter;

/**
 * Attaches the document selected in the notification (e.g. an invoice) as the
 * ##document## token. The order keeps one document per type, so every notification
 * attaches the same document with the same number. The document is converted to PDF
 * if dompdf/dompdf is installed, and attached as HTML otherwise.
 *
 * @internal
 */
#[AsEventListener]
class DocumentNotificationTokensListener
{
    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly DocumentRegistry $documentRegistry,
        private readonly DocumentManager $documentManager,
        private readonly NotificationCenter $notificationCenter,
        private readonly TranslatorInterface $translator,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
        #[Autowire('%contao.web_dir%')]
        private readonly string $webDir,
    ) {
    }

    public function __invoke(CollectOrderNotificationTokensEvent $event): void
    {
        $documentId = (int) $event->getNotificationConfig()->get('iso_document');
        $order = $event->getOrder();

        if ($documentId < 1 || !$order->getId()) {
            return;
        }

        $model = $this->framework->getAdapter(DocumentModel::class)->findById($documentId);

        if (!$model instanceof DocumentModel) {
            return;
        }

        $file = $this->documentManager->findForOrder($order->getId(), $documentId);

        if (!$file) {
            $document = $this->documentRegistry->get($model, $order->getContext());

            // Render the document in the language of the order, not the one of the
            // backend user who changes the order status
            $locale = $this->translator instanceof LocaleAwareInterface ? $this->translator->getLocale() : null;

            if (null !== $locale) {
                $this->translator->setLocale($order->getContext()->getLocale());
            }

            try {
                $file = $this->documentManager->create($order, $document);
            } finally {
                if (null !== $locale) {
                    $this->translator->setLocale($locale);
                }
            }
        }

        $voucher = $this->notificationCenter->getBulkyItemStorage()->store($this->createFileItem($file));

        $event->addToken('document', $voucher);
        $event->addBulkyItemVoucher($voucher);
    }

    private function createFileItem(OrderDocument $file): FileItem
    {
        $contents = $file->getContents();

        if (\is_resource($contents)) {
            rewind($contents);

            $contents = (string) stream_get_contents($contents);
        }

        $name = $file->getFilename();
        $mimeType = $file->getContentType();

        if ('text/html' === $mimeType && class_exists(Dompdf::class)) {
            $contents = $this->renderPdf($contents);
            $mimeType = 'application/pdf';
        }

        $extension = 'application/pdf' === $mimeType ? '.pdf' : ('text/html' === $mimeType ? '.html' : '');

        if ('' !== $extension && !str_ends_with(strtolower($name), $extension)) {
            $name .= $extension;
        }

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $contents);
        rewind($stream);

        return FileItem::fromStream($stream, $name, $mimeType, \strlen($contents));
    }

    private function renderPdf(string $html): string
    {
        // Load images from the local files only, never from remote URLs
        $options = new Options();
        $options->setChroot($this->projectDir);
        $options->setIsRemoteEnabled(false);
        $options->setDefaultPaperSize('a4');

        $dompdf = new Dompdf($options);
        $dompdf->setBasePath(rtrim($this->webDir, '/').'/');
        $dompdf->setProtocol('file://');
        $dompdf->loadHtml($html);
        $dompdf->render();

        return (string) $dompdf->output();
    }
}
