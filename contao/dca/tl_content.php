<?php

use Contao\System;
use Doctrine\DBAL\Types\Types;
use Isotope\CoreBundle\Checkout\CheckoutMethod;
use Isotope\CoreBundle\Product\Category\CategoryScope;

// Load labels for fields that are originating from modules
System::loadLanguageFile('tl_module');

$GLOBALS['TL_DCA']['tl_content']['palettes']['__selector__'][] = 'iso_checkout_method';
$GLOBALS['TL_DCA']['tl_content']['palettes']['__selector__'][] = 'iso_enableLimit';
$GLOBALS['TL_DCA']['tl_content']['palettes']['__selector__'][] = 'iso_emptyMessage';
$GLOBALS['TL_DCA']['tl_content']['palettes']['__selector__'][] = 'iso_emptyFilter';
$GLOBALS['TL_DCA']['tl_content']['palettes']['iso_productlist'] = '{type_legend},title,headline,type;{config_legend},numberOfItems,perPage,iso_category_scope,iso_searchFields,iso_filterQuery,iso_filterKey,iso_listingSortField,iso_listingSortDirection;{redirect_legend},iso_link_primary,iso_jump_first,iso_addProductJumpTo,iso_checkout_jumpTo,iso_checkout_guest_jumpTo;{reference_legend:hide},defineRoot;{template_legend:hide},customTpl,iso_list_layout,iso_gallery,iso_use_quantity,iso_hide_list,iso_hide_empty,iso_disable_options,iso_emptyMessage,iso_emptyFilter,iso_buttons;{protected_legend:hide},protected;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';
$GLOBALS['TL_DCA']['tl_content']['palettes']['iso_productreader'] = '{type_legend},title,headline,type;{config_legend},iso_use_quantity,iso_display404Page;{redirect_legend},iso_addProductJumpTo,iso_checkout_jumpTo,iso_checkout_guest_jumpTo;{template_legend:hide},customTpl,iso_reader_layout,iso_gallery,iso_disable_options,iso_buttons;{protected_legend:hide},protected;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';
$GLOBALS['TL_DCA']['tl_content']['palettes']['iso_cart'] = '{type_legend},title,headline,type;{redirect_legend},iso_cart_jumpTo,iso_checkout_jumpTo,iso_checkout_guest_jumpTo;{template_legend:hide},customTpl,iso_gallery,iso_emptyMessage;{protected_legend:hide},protected;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';
$GLOBALS['TL_DCA']['tl_content']['palettes']['iso_checkout'] = '{type_legend},title,headline,type;{config_legend},iso_checkout_method,iso_notifications;{redirect_legend},iso_checkout_skippable,orderCompleteJumpTo,iso_cart_jumpTo;{template_legend:hide},customTpl,iso_gallery;{iso_order_conditions_legend},iso_order_conditions;{protected_legend:hide},protected;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';
$GLOBALS['TL_DCA']['tl_content']['palettes']['iso_checkoutmember'] = '{type_legend},title,headline,type;{config_legend},iso_checkout_method,iso_notifications;{redirect_legend},iso_checkout_skippable,orderCompleteJumpTo,iso_login_jumpTo,iso_cart_jumpTo;{template_legend:hide},customTpl,iso_gallery;{iso_order_conditions_legend},iso_order_conditions;{protected_legend:hide},protected;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';
$GLOBALS['TL_DCA']['tl_content']['palettes']['iso_checkoutguest'] = '{type_legend},title,headline,type;{config_legend},iso_checkout_method,iso_notifications;{redirect_legend},iso_checkout_skippable,orderCompleteJumpTo,iso_cart_jumpTo;{template_legend:hide},customTpl,iso_gallery;{iso_order_conditions_legend},iso_order_conditions;{protected_legend:hide},protected;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';
$GLOBALS['TL_DCA']['tl_content']['palettes']['iso_checkoutboth'] = '{type_legend},title,headline,type;{config_legend},iso_checkout_method,iso_notifications;{redirect_legend},iso_checkout_skippable,orderCompleteJumpTo,iso_cart_jumpTo;{template_legend:hide},customTpl,iso_gallery;{iso_order_conditions_legend},iso_order_conditions;{protected_legend:hide},protected;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';
$GLOBALS['TL_DCA']['tl_content']['palettes']['iso_orderhistory'] = '{type_legend},title,headline,type;{config_legend},iso_config_ids;{redirect_legend},jumpTo,iso_cart_jumpTo;{template_legend:hide},customTpl;{protected_legend:hide},protected;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';
$GLOBALS['TL_DCA']['tl_content']['palettes']['iso_orderdetails'] = '{type_legend},title,headline,type;{config_legend},iso_loginRequired,iso_transaction_cancelled;{redirect_legend:hide},iso_cart_jumpTo;{template_legend:hide},customTpl,iso_gallery;{protected_legend:hide},protected;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';
$GLOBALS['TL_DCA']['tl_content']['palettes']['iso_configswitcher'] = '{type_legend},title,headline,type;{config_legend},iso_config_ids;{template_legend:hide},customTpl;{protected_legend:hide},protected;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';
$GLOBALS['TL_DCA']['tl_content']['palettes']['iso_productfilter'] = '{type_legend},title,headline,type;{config_legend},iso_category_scope,iso_filterQuery,iso_filterKey,iso_enableLimit,iso_filterFields,iso_filterHideSingle,iso_enableSearch,iso_sortingFields,iso_listingSortField,iso_listingSortDirection;{template_legend:hide},customTpl,iso_hide_list;{redirect_legend},jumpTo,iso_link_primary;{reference_legend:hide},defineRoot;{protected_legend:hide},protected;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';
$GLOBALS['TL_DCA']['tl_content']['palettes']['iso_cumulativefilter'] = '{type_legend},title,headline,type;{config_legend},iso_category_scope,iso_filterQuery,iso_filterKey,iso_cumulativeFields,iso_filterHideSingle,iso_listingSortField,iso_listingSortDirection;{template_legend:hide},customTpl,iso_hide_list;{redirect_legend},jumpTo;{reference_legend:hide},defineRoot;{protected_legend:hide},protected;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';
$GLOBALS['TL_DCA']['tl_content']['palettes']['iso_categoryfilter'] = '{type_legend},title,headline,type;{config_legend},levelOffset,showLevel,showProtected,showHidden,iso_filterKey;{reference_legend:hide},defineRoot;{template_legend:hide},customTpl,iso_hide_list;{redirect_legend},jumpTo;{protected_legend:hide},protected;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';
$GLOBALS['TL_DCA']['tl_content']['palettes']['iso_addressbook'] = '{type_legend},title,headline,type;{template_legend:hide},customTpl;{protected_legend:hide},protected;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';
$GLOBALS['TL_DCA']['tl_content']['palettes']['iso_relatedproducts'] = '{type_legend},title,headline,type;{config_legend},iso_related_categories,numberOfItems,perPage,iso_filterQuery,iso_listingSortField,iso_listingSortDirection;{redirect_legend},iso_addProductJumpTo;{template_legend:hide},customTpl,iso_list_layout,iso_gallery,iso_hide_empty,iso_use_quantity,iso_disable_options,iso_emptyMessage,iso_buttons;{protected_legend:hide},protected;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';
$GLOBALS['TL_DCA']['tl_content']['palettes']['iso_messages'] = '{type_legend},title,headline,type;{template_legend:hide},customTpl;{protected_legend:hide},protected;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';
$GLOBALS['TL_DCA']['tl_content']['subpalettes']['iso_enableLimit'] = 'iso_perPage';
$GLOBALS['TL_DCA']['tl_content']['subpalettes']['iso_emptyMessage'] = 'iso_noProducts';
$GLOBALS['TL_DCA']['tl_content']['subpalettes']['iso_emptyFilter'] = 'iso_noFilter';

// Define fields from tl_module if they do not exist in tl_content
$GLOBALS['TL_DCA']['tl_content']['palettes']['__selector__'][] = 'defineRoot';

$GLOBALS['TL_DCA']['tl_content']['subpalettes'] += [
    'defineRoot' => 'rootPage',
];

$GLOBALS['TL_DCA']['tl_content']['fields'] += [
    'defineRoot' => [
        'label' => &$GLOBALS['TL_LANG']['tl_module']['defineRoot'],
        'inputType' => 'checkbox',
        'eval' => ['submitOnChange' => true],
    ],
    'rootPage' => [
        'label' => &$GLOBALS['TL_LANG']['tl_module']['rootPage'],
        'inputType' => 'pageTree',
        'foreignKey' => 'tl_page.title',
        'eval' => ['fieldType' => 'radio', 'tl_class' => 'clr'],
        'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
    ],
    'levelOffset' => [
        'label' => &$GLOBALS['TL_LANG']['tl_module']['levelOffset'],
        'inputType' => 'text',
        'eval' => ['maxlength' => 5, 'rgxp' => 'natural', 'tl_class' => 'w25 clr'],
    ],
    'showLevel' => [
        'label' => &$GLOBALS['TL_LANG']['tl_module']['showLevel'],
        'inputType' => 'text',
        'eval' => ['maxlength' => 5, 'rgxp' => 'natural', 'tl_class' => 'w25'],
    ],
    'hardLimit' => [
        'label' => &$GLOBALS['TL_LANG']['tl_module']['hardLimit'],
        'inputType' => 'checkbox',
        'eval' => ['tl_class' => 'w25'],
    ],
    'showProtected' => [
        'label' => &$GLOBALS['TL_LANG']['tl_module']['showProtected'],
        'inputType' => 'checkbox',
        'eval' => ['tl_class' => 'w25'],
    ],
    'showHidden' => [
        'label' => &$GLOBALS['TL_LANG']['tl_module']['showHidden'],
        'inputType' => 'checkbox',
        'eval' => ['tl_class' => 'w25'],
    ],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_list_layout'] = [
    'default' => 'isotope/product/list',
    'inputType' => 'select',
    'eval' => ['includeBlankOption' => true, 'tl_class' => 'w50', 'chosen' => true],
    'sql' => ['type' => Types::STRING, 'length' => 64, 'default' => ''], // cannot use virtual fields, @see https://github.com/contao/contao/issues/9905
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_reader_layout'] = [
    'default' => 'isotope/product/reader',
    'inputType' => 'select',
    'eval' => ['includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
    'sql' => ['type' => Types::STRING, 'length' => 64, 'default' => ''], // cannot use virtual fields, @see https://github.com/contao/contao/issues/9905
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_gallery'] = [
    'inputType' => 'select',
    'foreignKey' => 'tl_iso_gallery.name',
    'eval' => ['includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_jump_first'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_link_primary'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_hide_list'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_hide_empty'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_disable_options'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_use_quantity'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_display404Page'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_checkout_method'] = [
    'inputType' => 'radio',
    'default' => 'member',
    'enum' => CheckoutMethod::class,
    'eval' => ['mandatory' => true, 'submitOnChange' => true],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_login_jumpTo'] = [
    'inputType' => 'pageTree',
    'foreignKey' => 'tl_page.title',
    'eval' => ['fieldType' => 'radio', 'mandatory' => true, 'tl_class' => 'clr'],
    'explanation' => 'jumpTo',
    'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_loginRequired'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_transaction_cancelled'] = [
    'inputType' => 'select',
    'eval' => ['includeBlankOption' => true, 'tl_class' => 'w50'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_addProductJumpTo'] = [
    'inputType' => 'pageTree',
    'foreignKey' => 'tl_page.title',
    'eval' => ['fieldType' => 'radio', 'tl_class' => 'clr'],
    'explanation' => 'jumpTo',
    'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_config_id'] = [
    'inputType' => 'select',
    'foreignKey' => 'tl_iso_config.name',
    'eval' => ['includeBlankOption' => true, 'mandatory' => true, 'tl_class' => 'w50'],
    'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_config_ids'] = [
    'inputType' => 'checkboxWizard',
    'foreignKey' => 'tl_iso_config.name',
    'eval' => ['multiple' => true, 'mandatory' => true, 'csv' => ',', 'tl_class' => 'clr'],
    'relation' => ['type' => 'hasMany', 'load' => 'lazy'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['orderCompleteJumpTo'] = [
    'inputType' => 'pageTree',
    'foreignKey' => 'tl_page.title',
    'eval' => ['mandatory' => true, 'fieldType' => 'radio', 'tl_class' => 'clr'],
    'explanation' => 'jumpTo',
    'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_checkout_skippable'] = [
    'inputType' => 'checkbox',
    'options' => ['billing_address', 'shipping_address', 'payment_method', 'shipping_method'],
    'reference' => &$GLOBALS['TL_LANG']['tl_content']['iso_checkout_skippable'],
    'eval' => ['multiple' => true, 'csv' => ',', 'tl_class' => 'clr'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_order_conditions'] = [
    'inputType' => 'rowWizard',
    'fields' => [
        'form' => [
            'label' => &$GLOBALS['TL_LANG']['tl_content']['iso_order_conditions']['form'],
            'inputType' => 'select',
            'foreignKey' => 'tl_form.title',
            'eval' => [
                'includeBlankOption' => true,
                'style' => 'width:300px',
                'chosen' => true,
            ],
        ],
        'step' => [
            'label' => &$GLOBALS['TL_LANG']['tl_content']['iso_order_conditions']['step'],
            'inputType' => 'select',
            'reference' => &$GLOBALS['TL_LANG']['tl_content']['iso_order_conditions']['step'],
            'eval' => [
                'decodeEntities' => true,
                'includeBlankOption' => true,
                'style' => 'width:150px',
            ],
        ],
        'position' => [
            'label' => &$GLOBALS['TL_LANG']['tl_content']['iso_order_conditions']['position'],
            'default' => 'before',
            'inputType' => 'select',
            'options' => ['before', 'after'],
            'reference' => &$GLOBALS['TL_LANG']['tl_content']['iso_order_conditions']['position'],
            'eval' => [
                'style' => 'width:150px',
            ],
        ],
        'product_types' => [
            'label' => &$GLOBALS['TL_LANG']['tl_content']['iso_order_conditions']['product_types'],
            'inputType' => 'select',
            'foreignKey' => 'tl_iso_producttype.name',
            'eval' => [
                'multiple' => true,
                'chosen' => true,
                'style' => 'width:300px',
            ],
        ],
        'product_types_condition' => [
            'label' => &$GLOBALS['TL_LANG']['tl_content']['iso_order_conditions']['product_types_condition'],
            'inputType' => 'select',
            'options' => ['oneAvailable', 'allAvailable', 'onlyAvailable'],
            'reference' => &$GLOBALS['TL_LANG']['tl_content']['iso_order_conditions']['product_types_condition'],
            'eval' => [
                'style' => 'width:300px',
            ],
        ],
    ],
    'eval' => [
        'decodeEntities' => true,
        'tl_class' => 'clr',
    ],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_emptyMessage'] = [
    'inputType' => 'checkbox',
    'eval' => ['submitOnChange' => true, 'tl_class' => 'clr w50'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_noProducts'] = [
    'inputType' => 'text',
    'eval' => ['maxlength' => 255, 'tl_class' => 'clr long'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_emptyFilter'] = [
    'inputType' => 'checkbox',
    'eval' => ['submitOnChange' => true, 'tl_class' => 'clr'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_noFilter'] = [
    'inputType' => 'text',
    'eval' => ['maxlength' => 255, 'tl_class' => 'clr long'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_category_scope'] = [
    'inputType' => 'radio',
    'default' => 'current_category',
    'enum' => CategoryScope::class,
    'explanation' => 'iso_category_scope',
    'eval' => ['tl_class' => 'clr w50', 'helpwizard' => true],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_filterQuery'] = [
    'inputType' => 'text',
    'explanation' => 'iso_filterQuery',
    'eval' => ['preserveTags' => true, 'tl_class' => 'clr w50', 'helpwizard' => true],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_filterKey'] = [
    'inputType' => 'text',
    'eval' => ['tl_class' => 'w50'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_filterFields'] = [
    'inputType' => 'checkboxWizard',
    'eval' => ['multiple' => true, 'csv' => ',', 'tl_class' => 'clr w50'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_filterHideSingle'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_enableSearch'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_searchFields'] = [
    'inputType' => 'checkbox',
    'eval' => ['multiple' => true, 'csv' => ',', 'tl_class' => 'clr w50'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_sortingFields'] = [
    'inputType' => 'checkboxWizard',
    'eval' => ['multiple' => true, 'csv' => ',', 'tl_class' => 'clr w50'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_enableLimit'] = [
    'inputType' => 'checkbox',
    'eval' => ['submitOnChange' => true, 'tl_class' => 'clr w50 m12'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_perPage'] = [
    'default' => '8,12,32,64',
    'inputType' => 'text',
    'eval' => ['mandatory' => true, 'maxlength' => 64, 'rgxp' => 'extnd', 'tl_class' => 'w50'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_cart_jumpTo'] = [
    'inputType' => 'pageTree',
    'foreignKey' => 'tl_page.title',
    'eval' => ['fieldType' => 'radio', 'tl_class' => 'clr'],
    'explanation' => 'jumpTo',
    'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_checkout_jumpTo'] = [
    'inputType' => 'pageTree',
    'foreignKey' => 'tl_page.title',
    'eval' => ['fieldType' => 'radio', 'tl_class' => 'clr'],
    'explanation' => 'jumpTo',
    'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_checkout_guest_jumpTo'] = [
    'inputType' => 'pageTree',
    'foreignKey' => 'tl_page.title',
    'eval' => ['fieldType' => 'radio', 'tl_class' => 'clr'],
    'explanation' => 'jumpTo',
    'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_listingSortField'] = [
    'inputType' => 'select',
    'eval' => ['includeBlankOption' => true, 'tl_class' => 'clr w50'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_listingSortDirection'] = [
    'default' => 'DESC',
    'inputType' => 'select',
    'options' => ['DESC', 'ASC'],
    'reference' => &$GLOBALS['TL_LANG']['tl_content']['sortingDirection'],
    'eval' => ['tl_class' => 'w50'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_buttons'] = [
    'inputType' => 'checkboxWizard',
    'default' => 'add_to_cart',
    'reference' => &$GLOBALS['TL_LANG']['MSC']['buttonLabel'],
    'eval' => ['multiple' => true, 'csv' => ',', 'tl_class' => 'clr'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_related_categories'] = [
    'inputType' => 'checkboxWizard',
    'foreignKey' => 'tl_iso_related_category.name',
    'eval' => ['mandatory' => true, 'multiple' => true, 'csv' => ',', 'tl_class' => 'clr'],
    'relation' => ['type' => 'hasMany', 'load' => 'lazy'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_notifications'] = [
    'inputType' => 'select',
    'foreignKey' => 'tl_nc_notification.title',
    'eval' => ['multiple' => true, 'csv' => ',', 'includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
    'relation' => ['type' => 'hasMany', 'load' => 'lazy'],
];

$GLOBALS['TL_DCA']['tl_content']['fields']['iso_cumulativeFields'] = [
    'inputType' => 'rowWizard',
    'explanation' => 'iso_cumulativeFields',
    'targetColumn' => 'jsonData', // Necessary because the save_callback would prevent default Contao behaviour
    'fields' => [
        'attribute' => [
            'label' => &$GLOBALS['TL_LANG']['tl_content']['iso_cumulativeFields']['attribute'],
            'inputType' => 'select',
            'eval' => ['mandatory' => true, 'includeBlankOption' => true, 'chosen' => true, 'style' => 'width:300px'],
        ],
        'queryType' => [
            'label' => &$GLOBALS['TL_LANG']['tl_content']['iso_cumulativeFields']['queryType'],
            'default' => 'and',
            'inputType' => 'select',
            'options' => ['and', 'or'],
            'reference' => &$GLOBALS['TL_LANG']['tl_content']['iso_cumulativeFields']['queryType'],
        ],
        'matchCount' => [
            'label' => &$GLOBALS['TL_LANG']['tl_content']['iso_cumulativeFields']['matchCount'],
            'default' => 'none',
            'inputType' => 'select',
            'options' => ['none', 'all', 'new'],
            'reference' => &$GLOBALS['TL_LANG']['tl_content']['iso_cumulativeFields']['matchCount'],
        ],
    ],
    'eval' => ['mandatory' => true, 'helpwizard' => true, 'tl_class' => 'clr'],
];
