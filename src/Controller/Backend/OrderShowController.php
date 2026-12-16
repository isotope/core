<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Controller\Backend;

use Contao\Controller;
use Contao\CoreBundle\Controller\Backend\AbstractBackendController;
use Contao\CoreBundle\DataContainer\ValueFormatter;
use Contao\CoreBundle\DataContainer\VirtualFieldsHandler;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Contao\CoreBundle\Security\DataContainer\ReadAction;
use Contao\CoreBundle\Security\DataContainer\UpdateAction;
use Contao\StringUtil;
use Contao\System;
use Doctrine\DBAL\Connection;
use Isotope\CoreBundle\ProductCollection\Extension\OrderConditionsExtension;
use Isotope\CoreBundle\ProductCollection\Order\Order;
use Isotope\CoreBundle\Security\IsotopeCorePermissions;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
#[Route('%contao.backend.route_prefix%/isotope-order/show/{id}', requirements: ['id' => '[1-9]\d*'], defaults: ['_scope' => 'backend'], methods: ['GET'])]
class OrderShowController extends AbstractBackendController
{
    public function __construct(
        private readonly Connection $connection,
        #[Autowire(service: 'contao.data_container.value_formatter')] private readonly ValueFormatter $valueFormatter,
        #[Autowire(service: 'contao.data_container.virtual_fields_handler')] private readonly VirtualFieldsHandler $virtualFieldsHandler,
    ) {
    }

    public function __invoke(int $id): Response
    {
        $this->denyAccessUnlessGranted(IsotopeCorePermissions::USER_CAN_ACCESS_ORDERS);
        $this->initializeContaoFramework();

        System::loadLanguageFile('tl_iso_product_collection');
        Controller::loadDataContainer('tl_iso_product_collection');

        $record = $this->connection->fetchAssociative('SELECT * FROM tl_iso_product_collection WHERE id=?', [$id]);

        if (Order::getType() !== ($record['type'] ?? null)) {
            throw new NotFoundHttpException();
        }

        $this->denyAccessUnlessGranted(ContaoCorePermissions::DC_PREFIX.'tl_iso_product_collection', new ReadAction('tl_iso_product_collection', $record));

        $extensions = json_decode($record['extensions'] ?? '', true);
        $formData = $extensions[OrderConditionsExtension::class] ?? [];

        // Isotope 2 stored non-column order properties in the settings blob.
        if (!\is_array($formData) || [] === $formData) {
            $settings = StringUtil::deserialize($record['settings'] ?? null, true);
            $formData = StringUtil::deserialize($settings['email_data'] ?? null);
        }

        $fields = $this->getOrderFields($record);
        $fields = $this->addRelatedRecordActions($fields, $record);

        return $this->render('@Contao/backend/isotope/order-show.html.twig', [
            'fields' => $fields,
            'form_data' => array_map(
                fn (mixed $value): string => $this->valueFormatter->format('', '', $value, null),
                \is_array($formData) ? $formData : [],
            ),
        ]);
    }

    private function getOrderFields(array $record): array
    {
        $record = $this->virtualFieldsHandler->expandFields($record, 'tl_iso_product_collection');
        $config = $GLOBALS['TL_DCA']['tl_iso_product_collection']['fields'] ?? [];
        $fields = [];

        foreach (array_unique(['id', 'pid', 'sorting', 'tstamp', ...array_keys($config)]) as $field) {
            if (
                !\array_key_exists($field, $record)
                || 'password' === ($config[$field]['inputType'] ?? null)
                || ($config[$field]['eval']['doNotShow'] ?? false)
                || ($config[$field]['eval']['hideInput'] ?? false)
            ) {
                continue;
            }

            $label = $config[$field]['label'] ?? $GLOBALS['TL_LANG']['MSC'][$field] ?? null;

            $fields[$field] = [
                'label' => (\is_array($label) ? ($label[0] ?? null) : $label) ?: '-',
                'value' => $this->valueFormatter->format('tl_iso_product_collection', $field, $record[$field], null),
            ];
        }

        return $fields;
    }

    private function addRelatedRecordActions(array $fields, array $record): array
    {
        $relations = [
            'member' => ['tl_member', 'member', null],
            'config_id' => ['tl_iso_config', 'iso_setup', 'configs'],
            'payment_id' => ['tl_iso_payment', 'iso_setup', 'payment'],
            'shipping_id' => ['tl_iso_shipping', 'iso_setup', 'shipping'],
        ];

        foreach (array_intersect_key($relations, $fields) as $field => [$table, $module, $config]) {
            if (!($id = (int) ($record[$field] ?? 0))) {
                continue;
            }

            if (!$this->isGranted(ContaoCorePermissions::USER_CAN_ACCESS_MODULE, $module)) {
                continue;
            }

            if (
                null !== $config && (
                    !$this->isGranted(IsotopeCorePermissions::USER_CAN_ACCESS_MODULE, $config)
                    || !$this->isGranted(ContaoCorePermissions::USER_CAN_EDIT_FIELDS_OF_TABLE, $table)
                )
            ) {
                continue;
            }

            Controller::loadDataContainer($table);

            $relatedRecord = $this->connection->fetchAssociative('SELECT * FROM '.$this->connection->quoteIdentifier($table).' WHERE id=?', [$id]);

            if (!$relatedRecord || !$this->isGranted(ContaoCorePermissions::DC_PREFIX.$table, new ReadAction($table, $relatedRecord))) {
                continue;
            }

            $operations = $GLOBALS['TL_DCA'][$table]['list']['operations'] ?? [];
            $parameters = ['do' => $module, 'table' => $table, 'id' => $id];
            $infoUrl = isset($operations['show']) ? $this->generateUrl('contao_backend', $parameters + ['act' => 'show']) : null;
            $editUrl = null;

            if (
                isset($operations['edit'])
                && !($GLOBALS['TL_DCA'][$table]['config']['notEditable'] ?? false)
                && $this->isGranted(ContaoCorePermissions::DC_PREFIX.$table, new UpdateAction($table, $relatedRecord))
            ) {
                $editUrl = $this->generateUrl('contao_backend', $parameters + ['act' => 'edit']);
            }

            if ($infoUrl || $editUrl) {
                $fields[$field]['actions'] = [
                    'id' => $id,
                    'info_url' => $infoUrl,
                    'edit_url' => $editUrl,
                ];
            }
        }

        return $fields;
    }
}
