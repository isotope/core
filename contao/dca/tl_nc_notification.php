<?php

use Doctrine\DBAL\Types\Types;

$GLOBALS['TL_DCA']['tl_nc_notification']['palettes']['iso_order'] = '{title_legend},title,type;{config_legend},iso_collectionTpl,iso_gallery,iso_document';
$GLOBALS['TL_DCA']['tl_nc_notification']['palettes']['iso_order_update'] = '{title_legend},title,type;{config_legend},iso_textCollectionTpl,iso_collectionTpl,iso_gallery,iso_document';

$GLOBALS['TL_DCA']['tl_nc_notification']['fields']['iso_collectionTpl'] = [
    'inputType' => 'select',
    'eval' => ['chosen' => true, 'tl_class' => 'w33'],
    'sql' => ['type' => Types::STRING, 'length' => 64, 'default' => ''],
];

$GLOBALS['TL_DCA']['tl_nc_notification']['fields']['iso_textCollectionTpl'] = [
    'inputType' => 'select',
    'eval' => ['chosen' => true, 'tl_class' => 'w33'],
    'sql' => ['type' => Types::STRING, 'length' => 64, 'default' => ''],
];

$GLOBALS['TL_DCA']['tl_nc_notification']['fields']['iso_gallery'] = [
    'inputType' => 'select',
    'foreignKey' => 'tl_iso_gallery.name',
    'eval' => ['includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w33'],
    'sql' => ['type' => Types::INTEGER, 'unsigned' => true, 'default' => 0],
];

$GLOBALS['TL_DCA']['tl_nc_notification']['fields']['iso_document'] = [
    'inputType' => 'select',
    'foreignKey' => 'tl_iso_document.name',
    'eval' => ['includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w33'],
    'sql' => ['type' => Types::INTEGER, 'unsigned' => true, 'default' => 0],
    'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
];
