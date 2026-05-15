<?php

namespace ZYXFixer;

return [
    'view_manager' => [
        'template_path_stack' => [
            // dirname(__DIR__) . '/view/advanced-search-properties',
            // dirname(__DIR__) . '/view/AdvancedSearch',
            // dirname(__DIR__) . '/view/ItemSetsTree',
        ],
    ],
    'controllers' => [
        'factories' => [
            // 'Omeka\Controller\Login' => Service\Controller\LoginControllerFactory::class,
        ],
    ],
    'translator' => [
        'translation_file_patterns' => [
            // [
            //     'type' => 'gettext',
            //     'base_dir' => dirname(__DIR__) . '/language/',
            //     'pattern' => '%s.mo',
            //     'text_domain' => null,
            // ],
            // [
            //     'type' => 'gettext',
            //     'base_dir' => dirname(__DIR__) . '/language/Log/',
            //     'pattern' => '%s.mo',
            //     'text_domain' => null,
            // ],
            // [
            //     'type' => 'gettext',
            //     'base_dir' => dirname(__DIR__) . '/language/ItemSetsTree/',
            //     'pattern' => '%s.mo',
            //     'text_domain' => null,
            // ],
        ],
    ],
    'ZYXFixer' => [
        'fixing-user-searchs-query' => True,
        'fixing-owner-media-onupdate-item' => True,
        'fixing-stylesheet' => True,

    ],
    'oaipmh_harvester_maps' => [
        'invokables' => [
            // 'oai_dc_extended' => OaiPmh\HarvesterMap\OaiDcExtended::class,
            // 'qdc' => OaiPmh\HarvesterMap\OaiQDc::class,
        ],
    ],
    'oaipmh_harvester' => [
        'oai_dc_extended' => [ // example config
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
