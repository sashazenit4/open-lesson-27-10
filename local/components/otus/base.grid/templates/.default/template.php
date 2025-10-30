<?php

use Bitrix\Main\Web\Json;
use Bitrix\Main\Loader;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/**
 * @var array $arResult
 * @var array $arParams
 * @global $APPLICATION
 * @global $component
 */

Loader::includeModule('ui');

$APPLICATION->IncludeComponent('bitrix:main.ui.filter', '', [
        'FILTER_ID' => $arResult['FILTER_ID'],
        'GRID_ID' => $arResult['FILTER_ID'],
        'ENABLE_FIELDS_SEARCH' => false,
        'FILTER' => $arResult['UI_FILTER'],
        'ENABLE_LIVE_SEARCH' => true,
        'ENABLE_LABEL' => true
]);

$APPLICATION->IncludeComponent(
        'bitrix:main.ui.grid',
        '',
        [
                'GRID_ID' => $arResult['FILTER_ID'],
                'HEADERS' => $arResult['HEADERS'],
                'ROWS' => $arResult['GRID_LIST'],
                'TOTAL_ROWS_COUNT' => $arResult['NAV']->getRecordCount(),
                'NAV_OBJECT' => $arResult['NAV'],
                'AJAX_MODE' => 'Y',
                'AJAX_LOADER' => $arParams['AJAX_LOADER'],
                'ALLOW_COLUMNS_SORT' => true,
                'ALLOW_ROWS_SORT' => [],
                'ALLOW_COLUMNS_RESIZE' => true,
                'ALLOW_HORIZONTAL_SCROLL' => true,
                'ALLOW_SORT' => true,
                'ALLOW_PIN_HEADER' => true,
                'ACTION_PANEL' => [
                        'GROUPS' => [
                                [
                                        'ITEMS' => [
                                                'TYPE' => \Bitrix\Main\Grid\Panel\Types::BUTTON,
                                                'ID' => 'showMeme',
                                                'NAME' => 'Показать мем',
                                                'ONCHANGE' => [
//                                                'ACTION' => \Bitrix\Main\Grid\Panel\Actions::CREATE,
                                                        'DATA' => [
                                                                'JS' => 'showMeme()',
                                                        ],
                                                ],
                                        ],
                                ],
                        ],
                ],
                'SHOW_ACTION_PANEL' => true,
                'SHOW_CHECK_ALL_CHECKBOXES' => true,
                'SHOW_ROW_CHECKBOXES' => true,
                'SHOW_ROW_ACTIONS_MENU' => true,
                'SHOW_GRID_SETTINGS_MENU' => true,
                'SHOW_NAVIGATION_PANEL' => true,
                'SHOW_PAGINATION' => true,
                'SHOW_SELECTED_COUNTER' => true,
                'SHOW_TOTAL_COUNTER' => true,
                'SHOW_PAGESIZE' => true,
                'SHOW_ACTION_PANEL' => true,
                'ENABLE_COLLAPSIBLE_ROWS' => true,
                'ALLOW_SAVE_ROWS_STATE' => true,
                'SHOW_MORE_BUTTON' => false,
                'CURRENT_PAGE' => '',
                'DEFAULT_PAGE_SIZE' => 20,
                'PAGE_SIZES' => [
                        ['NAME' => 1, 'VALUE' => 1],
                        ['NAME' => 5, 'VALUE' => 5],
                        ['NAME' => 10, 'VALUE' => 10],
                        ['NAME' => 20, 'VALUE' => 20],
                        ['NAME' => 50, 'VALUE' => 50],
                ],
        ],
        $component
);
?>

<div class="custom-buttons-container">
    <?php foreach ($arResult['BUTTONS'] as $button) { ?>
        <button class="custom-button" data-action="<?= htmlspecialchars($button['ACTION']) ?>">
            <?= htmlspecialchars($button['TITLE']) ?>
        </button>
    <?php } ?>
</div>

<style>
    .custom-buttons-container {
        display: flex;
        gap: 10px;
        margin-bottom: 20px;
    }

    .custom-button {
        padding: 10px 20px;
        background-color: #007bff;
        color: white;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        transition: background-color 0.3s;
    }

    .custom-button:hover {
        background-color: #0056b3;
    }

    .custom-button:active {
        background-color: #004085;
    }
</style>

<script>
    BX.ready(function () {
        const buttons = document.querySelectorAll('.custom-button');
        buttons.forEach(button => {
            button.addEventListener('click', function () {
                const action = this.getAttribute('data-action');
                if (action === 'add') {
                    // Example: Open add book form
                    document.querySelector('.add-book-form-container').innerHTML = `
                    <form class="add-book-form">
                        <input type="text" name="title" placeholder="Book Title" required>
                        <input type="number" name="year" placeholder="Year">
                        <input type="number" name="pages" placeholder="Pages">
                        <textarea name="description" placeholder="Description"></textarea>
                        <input type="date" name="publish_date" placeholder="Publish Date">
                        <button type="submit">Save Book</button>
                    </form>
                `;
                } else if (action === 'export') {
                    redirectToExcel();
                }
                // Add more actions as needed
            });
        });
    });

    function redirectToExcel() {
        window.open(window.location.href + '&EXPORT_MODE=Y', '_self');
    }
</script>

<?php if (!empty($arParams['AJAX_LOADER'])) { ?>
    <script>
        BX.addCustomEvent('Grid::beforeRequest', function (gridData, argse) {
            if (argse.gridId !== '<?=$arResult['FILTER_ID'];?>') {
                return;
            }
            if (argse.url === '') {
                argse.url = "<?=$component->getPath()?>/lazyload.ajax.php?site=<?=\SITE_ID?>&internal=true&grid_id=<?=$arResult['FILTER_ID']?>&grid_action=filter&";
            }
            argse.method = 'POST';
            argse.data = <?= Json::encode($arParams['AJAX_LOADER']['data']) ?>;
        });
    </script>
<?php } ?>
