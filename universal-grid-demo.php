<?php

use Otus\Orm\BookTable;

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';

/**
 * @var CMain $APPLICATION
 */

$APPLICATION->SetTitle('Демо универсального грида');

$APPLICATION->IncludeComponent(
    'otus:new.book.grid',
    'toolbar',
    [
        'ORM_CLASS' => BookTable::class,
        'GRID_ID' => 'BOOK_GRID',
        'COLUMNS' => [
            ['id' => 'ID', 'name' => 'ID', 'sort' => 'ID', 'default' => true],
            ['id' => 'TITLE', 'name' => 'Title', 'sort' => 'TITLE', 'default' => true],
            ['id' => 'YEAR', 'name' => 'Year', 'sort' => 'YEAR', 'default' => true],
            ['id' => 'PAGES', 'name' => 'Pages', 'sort' => 'PAGES', 'default' => true],
            ['id' => 'PUBLISH_DATE', 'name' => 'Publish Date', 'sort' => 'PUBLISH_DATE', 'default' => true],
            ['id' => 'AUTHORS', 'name' => 'Authors', 'default' => true],
        ],
        'RELATIONS' => [
            [
                'NAME' => 'AUTHORS',
                'FIELDS' => ['FIRST_NAME'],
                'DISPLAY_FIELD' => 'FIRST_NAME',
            ],
        ],
        'ENABLE_EXCEL_EXPORT' => true,
    ]
);

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
