<?php

use Bitrix\Main\Localization\Loc;

require __DIR__ . '/../base.grid/class.php';
class NewBookGrid extends UniversalOrmGrid
{
    protected function getElementActions(array $fields): array
    {
        return [
            [
                'TITLE' => Loc::getMessage('BOOK_GRID_EDIT_BUTTON'),
                'ONCLICK' => "BX.BookGrid.editBook({$fields['ID']})",
            ],
            [
                'TITLE' => Loc::getMessage('BOOK_GRID_DELETE_BUTTON'),
                'ONCLICK' => "BX.BookGrid.deleteBook({$fields['ID']})",
            ],
        ];
    }

    protected function getHeaders(): array
    {
        return [
            ['id' => 'ID', 'name' => Loc::getMessage('BOOK_GRID_ID'), 'sort' => 'ID', 'default' => true],
            ['id' => 'TITLE', 'name' => Loc::getMessage('BOOK_GRID_TITLE'), 'sort' => 'TITLE', 'default' => true],
            ['id' => 'YEAR', 'name' => Loc::getMessage('BOOK_GRID_YEAR'), 'sort' => 'YEAR', 'default' => true],
            ['id' => 'PAGES', 'name' => Loc::getMessage('BOOK_GRID_PAGES'), 'sort' => 'PAGES', 'default' => true],
            ['id' => 'PUBLISH_DATE', 'name' => Loc::getMessage('BOOK_GRID_PUBLISH_DATE'), 'sort' => 'PUBLISH_DATE', 'default' => true],
            ['id' => 'AUTHORS', 'name' => Loc::getMessage('BOOK_GRID_AUTHORS'), 'default' => true],
            ['id' => 'EDITORS', 'name' => Loc::getMessage('BOOK_GRID_EDITORS'), 'default' => true],
            ['id' => 'PUBLISHER', 'name' => Loc::getMessage('BOOK_GRID_PUBLISHER'), 'default' => true],
        ];
    }
}
