<?php

declare(strict_types=1);

$aTheme = [
    'id'             => 'testChildTheme',
    'title'          => 'Test Child Theme',
    'parentTheme'    => 'testTheme',
    'parentVersions' => ['1.0'],
    'settings'       => [
        [
            'group' => 'display',
            'name'  => 'sTestChildThemeSetting',
            'type'  => 'str',
            'value' => 'child-default-value',
        ],
    ],
];
