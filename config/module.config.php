<?php

namespace ZYXFixer;

return [
    'api_adapters' => [
        'invokables' => [
            // 'custom_vocabs' => Api\Adapter\CustomVocabAdapter::class, // Fix CustomVocabAdapter/Representation
            'itemsFixed' => Api\Adapter\ItemAdapter::class,
        ],
        // 'aliases' => [
            // 'items' => 'itemsFixed',
        // ],
        'delegators' => [
        //     'CustomVocab\Api\Adapter\CustomVocabAdapter' => [
        //         Api\Adapter\CustomVocabAdapter::class,
        //     ],
            'Omeka\Api\Adapter\ItemAdapter' => [
                Service\Delegator\ItemAdapterDelegatorFactory::class,
            ],
        ],
    ],
    'view_manager' => [
        'template_path_stack' => [
            // dirname(__DIR__) . '/view/advanced-search-properties',
            // dirname(__DIR__) . '/view/AdvancedSearch',
            dirname(__DIR__) . '/view/ItemSetsTree', // Fix url in browse if user Clean Url / Domain Manager 
        ],
    ],
    'controllers' => [
        'factories' => [
            'Omeka\Controller\Login' => Service\Controller\LoginControllerFactory::class, // Fix 
        ],
    ],
    'translator' => [
        'translation_file_patterns' => [  // Add your translations
            [
                'type' => 'gettext',
                'base_dir' => dirname(__DIR__) . '/language/',
                'pattern' => '%s.mo',
                'text_domain' => null,
            ],
            [
                'type' => 'gettext',
                'base_dir' => dirname(__DIR__) . '/language/ActivityLog/',
                'pattern' => '%s.mo',
                'text_domain' => null,
            ],
            [
                'type' => 'gettext',
                'base_dir' => dirname(__DIR__) . '/language/AdvancedResourceTemplate/',
                'pattern' => '%s.mo',
                'text_domain' => null,
            ],
            [
                'type' => 'gettext',
                'base_dir' => dirname(__DIR__) . '/language/EasyAdmin/',
                'pattern' => '%s.mo',
                'text_domain' => null,
            ],
            [
                'type' => 'gettext',
                'base_dir' => dirname(__DIR__) . '/language/Log/',
                'pattern' => '%s.mo',
                'text_domain' => null,
            ],
            [
                'type' => 'gettext',
                'base_dir' => dirname(__DIR__) . '/language/ItemSetsTree/',
                'pattern' => '%s.mo',
                'text_domain' => null,
            ],
        ],
    ],
    'navigation' => [
        'AdminModule' => [ // Fix resource object
            'reference' => [
                'label' => 'References', // @translate
                'route' => 'admin/reference',
                'resource' => 'Reference\Controller\Admin\ReferenceController',
                'privilege' => 'browse',
                'class' => 'o-icon- fa-sort-alpha-down',
            ],
        ],
    ],
    'ZYXFixer' => [
        'fixing-user-searchs-query' => True,
        'fixing-owner-media-onupdate-item' => True,
        'fixing-stylesheet' => True, // Add your stylesheet
    ],
    'oaipmh_harvester_maps' => [
        'invokables' => [ // Add Harvester Map
            'oai_dc_extended' => OaiPmh\HarvesterMap\OaiDcExtended::class,
            // 'qdc' => OaiPmh\HarvesterMap\OaiQDc::class,
        ],
    ],
    'oaipmh_harvester' => [ // Example configs
        'oai_dc_extended' => [
            'resource_template' => '8',
            'resource_class' => '36',
            'default_locale_is' => 'dcterms:language',
            'add_site_ids' => [
                '4'
            ],
            'adjustment_poperties' => [
                'dcterms:title' => ['ucfirst'],
                'dcterms:language' => ['type' => 'customvocab:1'],
                'dcterms:issued' => ['type' => 'numeric:timestamp'],
                'dcterms:relation' => ['type' => 'uri'],
            ],
            'unset_poperties' => [
                'by_term' => [
                    'dcterms:hasFormat',
                    'dcterms:isPartOf',
                    'dcterms:type',
                ],
                'by_language' => [
                    'ru'
                ]
            ],
            'add_poperties' => [
                'dcterms:type' => [
                    [
                        'type' => "customvocab:7",
                        'property_id' => '8',
                        'is_public' => true,
                        '@value' =>	'Article',
                        '@language' => 'en',
                    ],
                    [
                        'type' => "customvocab:4",
                        'property_id' => '8',
                        'is_public' => true,
                        '@value' =>	'Стаття',
                        '@language' => 'uk',
                    ],
                ]
            ],
            'add_item_sets_ids' => [
                '20553'
            ],
            'isItemSets' => [
                'owner' => '1',
                'resource_template' => '2',
                'set_it_child_selected_item_set' => true,
                'default_locale' => 'uk',
                'properties' => [
                    'dcterms:isPartOf' => ['term' => 'dcterms:title'],
                ]
            ],
            'isMedia' => [
                'resource_template' => '5',
                'resource_class' => '95',
                'properties' => [
                    'dcterms:hasFormat'
                ]
            ],
        ]
    ]
];
