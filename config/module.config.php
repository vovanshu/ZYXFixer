<?php

namespace ZYXFixer;

return [
    'view_manager' => [
        'template_path_stack' => [
            // dirname(__DIR__) . '/view/advanced-search-properties',
            // dirname(__DIR__) . '/view/AdvancedSearch',
        ],
    ],
    'controllers' => [
        'factories' => [
//            'Omeka\Controller\Login' => Service\Controller\LoginControllerFactory::class,
        ],
    ],
//    'translator' => [
//        'translation_file_patterns' => [
//            [
//                'type' => 'gettext',
//                'base_dir' => dirname(__DIR__) . '/language/',
//                'pattern' => '%s.mo',
//                'text_domain' => null,
//            ],
//        ],
//    ],
    'ZYXFixer' => [
        'fixing-user-searchs-query' => False,
        'fixing-owner-media-onupdate-item' => False,
        'fixing-stylesheet' => False,

    ],
];
