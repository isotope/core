<?php

use Contao\DataContainer;
use Contao\DC_Table;
use Contao\Input;
use Contao\System;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Types\Types;

$GLOBALS['TL_DCA']['tl_iso_product_collection'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'enableVersioning' => false,
        'ctable' => [
            'tl_iso_product_collection_item',
            'tl_iso_product_collection_log',
            'tl_iso_address',
            'tl_iso_order_transaction',
            'tl_iso_order_transaction_event',
            'tl_iso_order_document',
        ],
        'closed' => true,
        'notCreatable' => true,
        'notCopyable' => true,
        'notDeletable' => ('select' === Input::get('act')),
        'permissions' => ['update'],
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'uniqid,type' => 'unique',
                'member,store_id,type' => 'index',
                'uniqid,store_id,type' => 'index',
                'source_collection_id,type' => 'index',
                'type,store_id,document_number' => 'index',
                'type,order_status,locked,config_id,member' => 'index',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_SORTABLE,
            'fields' => ['locked DESC'],
            'panelLayout' => 'filter;sort,search,limit',
            'defaultSearchField' => 'document_number',
            'filter' => [['type=?', 'order'], 'order_status IS NOT NULL', ['locked!=?', '']],
        ],
        'label' => [
            'fields' => ['document_number', 'locked', 'billing_address_id', 'total', 'order_status'],
            'showColumns' => true,
        ],
        'operations' => [
            'details' => [
                'href' => 'act=edit',
                'icon' => 'images/order.svg',
                'primary' => true,
                'prefetch' => true,
                'attributes' => 'data-contao--deeplink-target="primary"',
            ],
            'documents' => [
                'href' => 'table=tl_iso_order_document',
                'icon' => 'document.svg',
            ],
            '-',
            'show',
            'show_billing' => [
                'href' => 'table=tl_iso_address&act=show',
                'icon' => 'show.svg',
                'method' => 'GET',
                'prefetch' => false,
            ],
            'show_shipping' => [
                'href' => 'table=tl_iso_address&act=show',
                'icon' => 'show.svg',
                'method' => 'GET',
                'prefetch' => false,
            ],
            '-',
            'delete',
        ],
    ],
    'palettes' => [
        '__selector__' => ['sendNotification'],
        'default' => '{status_legend},transaction_status,delivery_status,order_status,date_paid,date_shipped,notes,sendNotification,submit_buttons;{log_legend},order_log;{details_legend},details;{transaction_legend:hide},transaction_data',
    ],
    'subpalettes' => [
        'sendNotification' => 'notification,notification_shipping_tracking,notification_customer_notes',
    ],
    'fields' => [
        'id' => [
            'search' => true,
            'sql' => ['type' => Types::INTEGER, 'unsigned' => true, 'autoincrement' => true],
        ],
        'tstamp' => [
            'sql' => ['type' => Types::INTEGER, 'unsigned' => true, 'default' => 0],
        ],
        'type' => [
            'eval' => ['doNotShow' => true],
            'sql' => ['type' => Types::STRING, 'length' => 32, 'default' => ''],
        ],
        'member' => [
            'search' => true,
            'foreignKey' => "tl_member.CONCAT_WS(' ', company, firstname, lastname, street, postal, city)",
            'sql' => ['type' => Types::INTEGER, 'unsigned' => true, 'notnull' => false],
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
        ],
        'locked' => [
            'flag' => DataContainer::SORT_MONTH_DESC,
            'filter' => true,
            'sorting' => true,
            'eval' => ['rgxp' => 'datim', 'doNotShow' => true],
            'sql' => ['type' => Types::INTEGER, 'notnull' => false],
        ],
        'store_id' => [
            'eval' => ['doNotShow' => true],
            'sql' => ['type' => Types::INTEGER, 'unsigned' => true, 'default' => 0],
        ],
        'settings' => [
            'eval' => ['doNotShow' => true],
            'sql' => ['type' => Types::BLOB, 'length' => AbstractMySQLPlatform::LENGTH_LIMIT_BLOB, 'notnull' => false],
        ],
        'checkout_info' => [
            'eval' => ['doNotShow' => true],
            'sql' => ['type' => Types::BLOB, 'length' => AbstractMySQLPlatform::LENGTH_LIMIT_BLOB, 'notnull' => false],
        ],
        'payment_data' => [
            'eval' => ['doNotShow' => true],
            'sql' => ['type' => Types::BLOB, 'length' => AbstractMySQLPlatform::LENGTH_LIMIT_BLOB, 'notnull' => false],
        ],
        'shipping_data' => [
            'eval' => ['doNotShow' => true],
            'sql' => ['type' => Types::BLOB, 'length' => AbstractMySQLPlatform::LENGTH_LIMIT_BLOB, 'notnull' => false],
        ],
        'source_collection_id' => [
            'sql' => ['type' => Types::INTEGER, 'unsigned' => true, 'default' => 0],
            'relation' => ['type' => 'hasOne', 'load' => 'lazy', 'table' => 'tl_iso_product_collection'],
        ],
        'document_number' => [
            'search' => true,
            'sorting' => true,
            'sql' => ['type' => Types::STRING, 'length' => 64, 'default' => ''],
        ],
        'uniqid' => [
            'search' => true,
            'sql' => ['type' => Types::STRING, 'length' => 64, 'notnull' => false],
        ],
        'order_status' => [
            'filter' => true,
            'sorting' => true,
            'inputType' => 'select',
            'eval' => ['tl_class' => 'w33'],
            'sql' => ['type' => Types::STRING, 'length' => 32, 'notnull' => false],
        ],
        'transaction_status' => [
            'filter' => true,
            'inputType' => 'select',
            'eval' => ['tl_class' => 'w33'],
            'sql' => ['type' => Types::STRING, 'length' => 32, 'notnull' => false],
        ],
        'delivery_status' => [
            'filter' => true,
            'inputType' => 'select',
            'eval' => ['tl_class' => 'w33'],
            'sql' => ['type' => Types::STRING, 'length' => 32, 'notnull' => false],
        ],
        'date_paid' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'datim', 'datepicker' => true, 'tl_class' => 'clr w33'],
            'sql' => ['type' => Types::INTEGER, 'notnull' => false],
        ],
        'date_shipped' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'datim', 'datepicker' => true, 'tl_class' => 'w33'],
            'sql' => ['type' => Types::INTEGER, 'notnull' => false],
        ],
        'sendNotification' => [
            'inputType' => 'checkbox',
            'eval' => ['submitOnChange' => true, 'logAlwaysVisible' => true, 'tl_class' => 'clr', 'doNotShow' => true],
        ],
        'notification' => [
            'inputType' => 'select',
            'foreignKey' => 'tl_nc_notification.title',
            'eval' => ['mandatory' => true, 'includeBlankOption' => true, 'chosen' => true, 'logAlwaysVisible' => true, 'tl_class' => 'clr', 'doNotShow' => true],
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
        ],
        'notification_shipping_tracking' => [
            'inputType' => 'textarea',
            'eval' => ['logAlwaysVisible' => true, 'tl_class' => 'clr', 'doNotShow' => true],
        ],
        'notification_customer_notes' => [
            'inputType' => 'textarea',
            'eval' => ['logAlwaysVisible' => true, 'tl_class' => 'clr', 'doNotShow' => true],
        ],
        'submit_buttons' => [
            // input_field_callback from OrderLogListener
            'exclude' => false,
            'eval' => ['doNotShow' => true],
        ],
        'config_id' => [
            'filter' => true,
            'foreignKey' => 'tl_iso_config.name',
            'sql' => ['type' => Types::INTEGER, 'unsigned' => true, 'default' => 0],
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
        ],
        'payment_id' => [
            'filter' => true,
            'foreignKey' => 'tl_iso_payment.name',
            'sql' => ['type' => Types::INTEGER, 'unsigned' => true, 'default' => 0],
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
        ],
        'shipping_id' => [
            'filter' => true,
            'foreignKey' => 'tl_iso_shipping.name',
            'sql' => ['type' => Types::INTEGER, 'unsigned' => true, 'default' => 0],
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
        ],
        'billing_address_id' => [
            'search' => true,
            'foreignKey' => "tl_iso_address.CONCAT_WS(' ', company, firstname, lastname, street_1, street_2, street_3, postal, city)",
            'eval' => ['doNotShow' => true],
            'sql' => ['type' => Types::INTEGER, 'unsigned' => true, 'default' => 0],
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
        ],
        'shipping_address_id' => [
            'search' => true,
            'foreignKey' => "tl_iso_address.CONCAT_WS(' ', company, firstname, lastname, street_1, street_2, street_3, postal, city)",
            'eval' => ['doNotShow' => true],
            'sql' => ['type' => Types::INTEGER, 'unsigned' => true, 'default' => 0],
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
        ],
        'order_log' => [
            // input_field_callback from OrderLogListener
            'exclude' => false,
            'eval' => ['doNotShow' => true],
        ],
        'subtotal' => [
            'sql' => ['type' => Types::DECIMAL, 'precision' => 12, 'scale' => 2, 'default' => '0.00'],
        ],
        'tax_free_subtotal' => [
            'sql' => ['type' => Types::DECIMAL, 'precision' => 12, 'scale' => 2, 'default' => '0.00'],
        ],
        'total' => [
            'sorting' => true,
            'sql' => ['type' => Types::DECIMAL, 'precision' => 12, 'scale' => 2, 'default' => '0.00'],
        ],
        'tax_free_total' => [
            'sql' => ['type' => Types::DECIMAL, 'precision' => 12, 'scale' => 2, 'default' => '0.00'],
        ],
        'currency' => [
            'sql' => ['type' => Types::STRING, 'length' => 4, 'default' => ''],
        ],
        'language' => [
            'options_callback' => static fn () => System::getContainer()->get('contao.intl.locales')->getLocales(null, true),
            'sql' => ['type' => Types::STRING, 'length' => 5, 'default' => ''],
        ],
        'notes' => [
            'inputType' => 'textarea',
            'eval' => ['style' => 'height:80px;', 'tl_class' => 'clr'],
            'sql' => ['type' => Types::TEXT, 'length' => AbstractMySQLPlatform::LENGTH_LIMIT_TEXT, 'notnull' => false],
        ],
        'extensions' => [
            'exclude' => false,
            'eval' => ['doNotShow' => true],
            'sql' => ['type' => Types::BLOB, 'length' => AbstractMySQLPlatform::LENGTH_LIMIT_MEDIUMBLOB, 'notnull' => false],
        ],
        'details' => [
            // input_field_callback from OrderDetailsListener
            'exclude' => false,
            'eval' => ['doNotShow' => true],
        ],
        'transaction_data' => [
            // input_field_callback from OrderDetailsListener
            'exclude' => false,
            'eval' => ['doNotShow' => true],
        ],
    ],
];
