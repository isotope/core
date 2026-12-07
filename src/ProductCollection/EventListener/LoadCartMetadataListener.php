<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\ProductCollection\EventListener;

use Contao\CoreBundle\Framework\ContaoFramework;
use Isotope\CoreBundle\Model\AddressModel;
use Isotope\CoreBundle\Model\PaymentModel;
use Isotope\CoreBundle\Model\ShippingModel;
use Isotope\CoreBundle\ModelType\PaymentRegistry;
use Isotope\CoreBundle\ModelType\ShippingRegistry;
use Isotope\CoreBundle\ProductCollection\Cart\Cart;
use Isotope\CoreBundle\ProductCollection\Event\LoadCollectionTransactionEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(LoadCollectionTransactionEvent::NAME.'.post')]
class LoadCartMetadataListener
{
    public function __construct(
        private readonly PaymentRegistry $paymentRegistry,
        private readonly ShippingRegistry $shippingRegistry,
        private readonly ContaoFramework $framework,
    ) {
    }

    public function __invoke(LoadCollectionTransactionEvent $event): void
    {
        $cart = $event->getCollection();
        $cartModel = $event->getCollectionModel();
        $context = $event->getStoreContext();

        if (!$cart instanceof Cart) {
            return;
        }

        $cart->setBillingAddress(fn () => $this->loadAddress((int) $cartModel->billing_address_id));
        $cart->setShippingAddress(fn () => $this->loadAddress((int) $cartModel->shipping_address_id));

        if ($paymentId = $cartModel->payment_id) {
            $cart->setPaymentMethod(fn () => $this->paymentRegistry->get(PaymentModel::findById($paymentId), $context));
        }

        if ($shippingId = $cartModel->shipping_id) {
            $cart->setShippingMethod(fn () => $this->shippingRegistry->get(ShippingModel::findById($shippingId), $context));
        }
    }

    private function loadAddress(int $id): AddressModel|null
    {
        return $id ? $this->framework->getAdapter(AddressModel::class)->findById($id) : null;
    }
}
