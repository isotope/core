<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Test\EventListener\DataContainer\Product;

use Contao\CoreBundle\Picker\PickerBuilderInterface;
use Contao\DataContainer;
use Isotope\CoreBundle\EventListener\DataContainer\Product\AdvancedFilterPanelListener;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Attribute\AttributeBag;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

final class AdvancedFilterPanelListenerTest extends TestCase
{
    public function testSubmittedFilterIsAppliedImmediately(): void
    {
        $bag = new AttributeBag();
        $bag->setName('contao_backend');

        $session = new Session(new MockArraySessionStorage());
        $session->registerBag($bag);
        $session->start();

        $bag->set('filter', ['tl_iso_product' => ['iso_noimages' => '']]);

        $request = Request::create(
            '/',
            'POST',
            [
                'FORM_SUBMIT' => 'tl_filters',
                'iso_noimages' => '1',
                'iso_nocategory' => 'iso_nocategory',
            ],
        );
        $request->setSession($session);

        $stack = new RequestStack();
        $stack->push($request);

        $listener = new AdvancedFilterPanelListener(
            $this->createStub(Environment::class),
            $stack,
            $this->createStub(PickerBuilderInterface::class),
            $this->createStub(TranslatorInterface::class),
        );

        $previousDca = $GLOBALS['TL_DCA'] ?? [];
        $GLOBALS['TL_DCA']['tl_iso_product']['list']['sorting']['filter'] = [];

        try {
            $listener->applyFilters($this->createStub(DataContainer::class));

            $this->assertSame(
                [['language=? AND images IS NULL', '']],
                $GLOBALS['TL_DCA']['tl_iso_product']['list']['sorting']['filter'],
            );
        } finally {
            $GLOBALS['TL_DCA'] = $previousDca;
        }
    }
}
