<?php

use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UI\PageNavigation;
use Bitrix\Main\Grid\Options as GridOptions;
use Bitrix\Main\UI\Filter\Options as FilterOptions;
use Bitrix\Main\ORM\Query\Result;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorableImplementation;
use Bitrix\UI\Buttons\Color;
use Otus\Grid\GridTemplateEnum;
use Otus\Grid\GridTrait;
use Bitrix\Main\UI\Extension;

Extension::load('otus.helpers');

/**
 * Универсальный компонент для вывода данных из ORM в виде грида
 *
 * Параметры компонента:
 * - ORM_CLASS (обязательный) - полное имя класса ORM таблицы
 * - GRID_ID (необязательный) - идентификатор грида, по умолчанию формируется из имени класса
 * - COLUMNS - массив колонок для отображения
 * - RELATIONS - массив связей для выборки
 * - CUSTOM_FILTERS - массив дополнительных фильтров
 * - ENABLE_EXCEL_EXPORT - включить экспорт в Excel (по умолчанию true)
 */
class UniversalOrmGrid extends \CBitrixComponent implements Controllerable, Errorable
{
    use ErrorableImplementation;
    use GridTrait;

    protected string $gridId;
    protected string $ormClass;

    public function onPrepareComponentParams($arParams): array
    {
        // Обязательный параметр - класс ORM
        if (empty($arParams['ORM_CLASS'])) {
            throw new \Exception('Параметр ORM_CLASS обязателен');
        }

        $this->ormClass = $arParams['ORM_CLASS'];

        // Генерация GRID_ID из имени класса, если не задан
        if (empty($arParams['GRID_ID'])) {
            $className = basename(str_replace('\\', '/', $this->ormClass));
            $arParams['GRID_ID'] = strtoupper(preg_replace('/Table$/', '', $className)) . '_GRID';
        }

        $this->gridId = $arParams['GRID_ID'];

        // Параметры по умолчанию
        $arParams['COLUMNS'] = $arParams['COLUMNS'] ?? [];
        $arParams['RELATIONS'] = $arParams['RELATIONS'] ?? [];
        $arParams['CUSTOM_FILTERS'] = $arParams['CUSTOM_FILTERS'] ?? [];
        $arParams['ENABLE_EXCEL_EXPORT'] = $arParams['ENABLE_EXCEL_EXPORT'] ?? true;

        return $arParams;
    }

    public function listKeysSignedParameters(): array
    {
        return [
            'ORM_CLASS',
            'GRID_ID',
            'COLUMNS',
            'RELATIONS',
        ];
    }

    public function configureActions(): array
    {
        return [
            'deleteElement' => [
                'preFilters' => [
                    new \Bitrix\Main\Engine\ActionFilter\Authentication,
                ],
            ],
        ];
    }

    /**
     * Получение списка колонок для грида
     * Можно переопределить в наследнике для кастомизации
     */
    protected function getHeaders(): array
    {
        if (!empty($this->arParams['COLUMNS'])) {
            return $this->arParams['COLUMNS'];
        }

        // Автоматическое формирование колонок из полей таблицы
        $headers = [];
        $entity = $this->ormClass::getEntity();

        foreach ($entity->getFields() as $field) {
            $fieldName = $field->getName();

            // Пропускаем системные поля и поля связей
            if (in_array($fieldName, ['CREATED_BY', 'MODIFIED_BY']) ||
                $field instanceof \Bitrix\Main\ORM\Fields\Relations\Reference) {
                continue;
            }

            $headers[] = [
                'id' => $fieldName,
                'name' => $this->getFieldTitle($fieldName),
                'sort' => $fieldName,
                'default' => true,
            ];
        }

        return $headers;
    }

    /**
     * Получение человекочитаемого названия поля
     * Можно переопределить для использования языковых файлов
     */
    protected function getFieldTitle(string $fieldName): string
    {
        $message = Loc::getMessage('GRID_FIELD_' . $fieldName);
        if ($message) {
            return $message;
        }

        // Форматирование имени поля
        return ucfirst(str_replace('_', ' ', strtolower($fieldName)));
    }

    /**
     * Получение кнопок тулбара
     * Переопределите этот метод в наследнике для добавления кнопок
     */
    protected function getButtons(): array
    {
        $buttons = [];
        if ($this->arParams['ENABLE_EXCEL_EXPORT']) {
             $buttons[] = [
                'TITLE' => Loc::getMessage('BOOK_GRID_EXPORT_BUTTON'),
                'ACTION' => 'export',
                'TYPE' => 'button',
                'ONCLICK' => 'BX.Otus.Helpers.redirectToExcel',
                'COLOR' => Color::SUCCESS,
            ];
        }

        return $this->adaptButtons($buttons, $this->getTemplateEnum());
    }

    /**
     * @return GridTemplateEnum
     * Возвращает шаблон грида
     */
    protected function getTemplateEnum(): GridTemplateEnum
    {
        return match($this->getTemplateName()) {
            'toolbar' => GridTemplateEnum::Toolbar,
            'excel' => GridTemplateEnum::Excel,
            default => GridTemplateEnum::Default,
        };
    }

    /**
     * Получение действий для элемента
     * Переопределите этот метод в наследнике для добавления действий
     */
    protected function getElementActions(array $fields): array
    {
        return [];
    }

    public function executeComponent(): void
    {
        if ($this->request->get('EXPORT_MODE') == 'Y' && $this->arParams['ENABLE_EXCEL_EXPORT']) {
            $this->setTemplateName('excel');
        }

        $this->arResult['BUTTONS'] = $this->getButtons();
        $this->prepareGridData();

        $this->includeComponentTemplate();
    }

    /**
     * Подготовка данных для грида
     */
    private function prepareGridData(): void
    {
        $this->arResult['HEADERS'] = $this->getHeaders();
        $this->arResult['FILTER_ID'] = $this->gridId;

        $gridOptions = new GridOptions($this->gridId);
        $this->arResult['USED_HEADERS'] = $gridOptions->getUsedColumns($this->arResult['HEADERS']);

        if (!is_string($this->arResult['USED_HEADERS'][0])) {
            $this->arResult['USED_HEADERS'] = array_column($this->arResult['USED_HEADERS'], 'id');
        }

        $navParams = $gridOptions->getNavParams();

        $nav = new PageNavigation($this->gridId);
        $nav->allowAllRecords(true)
            ->setPageSize($navParams['nPageSize'])
            ->initFromUri();

        $filterOption = new FilterOptions($this->gridId);
        $filterData = $filterOption->getFilter([]);
        $filter = $this->prepareFilter($filterData);

        $sort = $gridOptions->getSorting([
            'sort' => ['ID' => 'DESC'],
            'vars' => ['by' => 'by', 'order' => 'order'],
        ]);

        // Формирование select с учетом связей
        $select = $this->buildSelect();

        // Получение ID элементов с учетом пагинации
        $elementIdsQuery = $this->ormClass::query()
            ->setSelect(['ID'])
            ->setFilter($filter)
            ->setLimit($nav->getLimit())
            ->setOffset($nav->getOffset())
            ->setOrder($sort['sort']);

        $countQuery = $this->ormClass::query()
            ->setSelect(['ID'])
            ->setFilter($filter);

        $nav->setRecordCount($countQuery->queryCountTotal());

        $elementIds = array_column($elementIdsQuery->exec()->fetchAll() ?? [], 'ID');

        if (!empty($elementIds)) {
            $elements = $this->ormClass::getList([
                'filter' => ['ID' => $elementIds] + $filter,
                'select' => $select,
                'order' => $sort['sort'],
            ]);

            $this->arResult['GRID_LIST'] = $this->prepareGridList($elements);
        } else {
            $this->arResult['GRID_LIST'] = [];
        }

        $this->arResult['NAV'] = $nav;
        $this->arResult['UI_FILTER'] = $this->getFilterFields();
    }

    /**
     * Построение массива select с учетом связей
     */
    protected function buildSelect(): array
    {
        $select = ['*'];

        if (!empty($this->arParams['RELATIONS'])) {
            foreach ($this->arParams['RELATIONS'] as $relation) {
                $relationName = $relation['NAME'];
                $fields = $relation['FIELDS'] ?? ['ID'];

                foreach ($fields as $field) {
                    $alias = strtoupper($relationName) . '_' . $field;
                    $select[$alias] = $relationName . '.' . $field;
                }
            }
        }

        return $select;
    }

    /**
     * Подготовка фильтра из данных UI фильтра
     * Можно переопределить для специфичной логики
     */
    protected function prepareFilter(array $filterData): array
    {
        $filter = [];
        unset($filterData['PRESET_ID']);
        unset($filterData['FILTER_ID']);
        unset($filterData['FILTER_APPLIED']);

        // Обработка поиска по всем полям
        if (!empty($filterData['FIND'])) {
            $filter['%TITLE'] = $filterData['FIND'];
        }

        // Обработка пользовательских фильтров
        if (!empty($this->arParams['CUSTOM_FILTERS'])) {
            foreach ($this->arParams['CUSTOM_FILTERS'] as $customFilter) {
                if (is_callable($customFilter)) {
                    $filter = array_merge($filter, $customFilter($filterData));
                }
            }
        }

        // Автоматическая обработка фильтров
        foreach ($filterData as $key => $value) {
            if (empty($value) || $key === 'FIND') {
                continue;
            }

            // Обработка диапазонов
            if (str_ends_with($key, '_from')) {
                $fieldName = substr($key, 0, -5);
                $filter['>=' . $fieldName] = $value;
            } elseif (str_ends_with($key, '_to')) {
                $fieldName = substr($key, 0, -3);
                $filter['<=' . $fieldName] = $value;
            } elseif (!str_contains($key, '_')) {
                $filter['=' . $key] = $value;
            }
        }

        return $filter;
    }

    /**
     * Подготовка списка для грида с группировкой по ID
     * Можно переопределить для специфичного форматирования
     */
    protected function prepareGridList(Result $elements): array
    {
        $gridList = [];
        $groupedElements = [];

        while ($element = $elements->fetch()) {
            $elementId = $element['ID'];

            if (!isset($groupedElements[$elementId])) {
                $groupedElements[$elementId] = $this->prepareElementData($element);
            } else {
                // Обработка связанных данных
                $groupedElements[$elementId] = $this->mergeRelatedData(
                    $groupedElements[$elementId],
                    $element
                );
            }
        }

        foreach ($groupedElements as $element) {
            $gridList[] = [
                'data' => $this->formatElementForGrid($element),
                'actions' => $this->getElementActions($element),
            ];
        }

        return $gridList;
    }

    /**
     * Подготовка данных элемента
     */
    protected function prepareElementData(array $element): array
    {
        $data = [];
        $entity = $this->ormClass::getEntity();

        foreach ($entity->getFields() as $field) {
            $fieldName = $field->getName();
            if (isset($element[$fieldName])) {
                $data[$fieldName] = $element[$fieldName];
            }
        }

        if (!empty($this->arParams['RELATIONS'])) {
            foreach ($this->arParams['RELATIONS'] as $relation) {
                $relationName = strtoupper($relation['NAME']);
                $data[$relationName] = [];
            }
        }

        return $data;
    }

    /**
     * Слияние связанных данных
     */
    protected function mergeRelatedData(array $existingData, array $newElement): array
    {
        if (!empty($this->arParams['RELATIONS'])) {
            foreach ($this->arParams['RELATIONS'] as $relation) {
                $relationName = strtoupper($relation['NAME']);
                $fields = $relation['FIELDS'] ?? ['ID'];

                $relatedData = [];
                foreach ($fields as $field) {
                    $key = $relationName . '_' . $field;
                    if (isset($newElement[$key])) {
                        $relatedData[$field] = $newElement[$key];
                    }
                }

                if (!empty($relatedData) && !in_array($relatedData, $existingData[$relationName])) {
                    $existingData[$relationName][] = $relatedData;
                }
            }
        }

        return $existingData;
    }

    /**
     * Форматирование элемента для отображения в гриде
     */
    protected function formatElementForGrid(array $element): array
    {
        $formatted = [];

        foreach ($this->arResult['HEADERS'] as $header) {
            $fieldId = $header['id'];

            if (isset($element[$fieldId])) {
                $formatted[$fieldId] = $this->formatFieldValue($fieldId, $element[$fieldId]);
            } else {
                $formatted[$fieldId] = '';
            }
        }

        // Форматирование связанных данных
        if (!empty($this->arParams['RELATIONS'])) {
            foreach ($this->arParams['RELATIONS'] as $relation) {
                $relationName = strtoupper($relation['NAME']);
                $displayField = $relation['DISPLAY_FIELD'] ?? 'ID';

                if (isset($element[$relationName]) && is_array($element[$relationName])) {
                    $values = array_map(function($item) use ($displayField) {
                        return $item[$displayField] ?? '';
                    }, $element[$relationName]);

                    $formatted[$relationName] = implode(', ', array_filter($values));
                }
            }
        }

        return $formatted;
    }

    /**
     * Форматирование значения поля
     * Можно переопределить для специфичного форматирования
     */
    protected function formatFieldValue(string $fieldName, $value)
    {
        if ($value instanceof \Bitrix\Main\Type\DateTime) {
            return $value->format('d.m.Y H:i:s');
        }

        if ($value instanceof \Bitrix\Main\Type\Date) {
            return $value->format('d.m.Y');
        }

        if (is_bool($value)) {
            return $value ? Loc::getMessage('GRID_YES') : Loc::getMessage('GRID_NO');
        }

        return $value;
    }

    /**
     * Получение полей фильтра
     */
    protected function getFilterFields(): array
    {
        $filterFields = [];
        $entity = $this->ormClass::getEntity();

        foreach ($entity->getFields() as $field) {
            $fieldName = $field->getName();

            if (in_array($fieldName, ['ID', 'CREATED_BY', 'MODIFIED_BY']) ||
                $field instanceof \Bitrix\Main\ORM\Fields\Relations\Reference ||
                $field instanceof \Bitrix\Main\ORM\Fields\Relations\ManyToMany ||
                $field instanceof \Bitrix\Main\ORM\Fields\Relations\OneToMany
            ) {
                continue;
            }

            $filterField = [
                'id' => $fieldName,
                'name' => $this->getFieldTitle($fieldName),
                'default' => false,
            ];

            // Определение типа фильтра по типу поля
            if ($field instanceof \Bitrix\Main\ORM\Fields\DatetimeField ||
                $field instanceof \Bitrix\Main\ORM\Fields\DateField) {
                $filterField['type'] = 'date';
            } elseif ($field instanceof \Bitrix\Main\ORM\Fields\IntegerField ||
                $field instanceof \Bitrix\Main\ORM\Fields\FloatField) {
                $filterField['type'] = 'number';
            } else {
                $filterField['type'] = 'string';
            }

            $filterFields[] = $filterField;
        }

        return $filterFields;
    }

    /**
     * Удаление элемента
     */
    public function deleteElementAction(int $elementId): array
    {
        $this->errorCollection = new ErrorCollection();

        try {
            $deleteResult = $this->ormClass::delete($elementId);

            if (!$deleteResult->isSuccess()) {
                $this->errorCollection->add($deleteResult->getErrors());
            }
        } catch (\Exception $e) {
            $this->errorCollection->add([new Error($e->getMessage())]);
        }

        return [];
    }
}
