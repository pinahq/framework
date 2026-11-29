<?php

namespace Pina\Controls\Record;

use Pina\App;
use Pina\Controls\Components\Card;
use Pina\Controls\Components\Table;
use Pina\Controls\Components\TableHeaderCell;
use Pina\Controls\Components\TableRow;
use Pina\Controls\Wrapper;
use Pina\Data\DataRecord;
use Pina\Data\DataTable;
use Pina\Data\Field;
use Pina\Http\Location;

class TableView extends Card
{
    /**
     * @var DataTable
     */
    protected $dataTable;

    /** @var Location */
    protected $location;

    protected $context = [];

    /** Поле enabled не выводится колонкой: выключенные строки помечаются классом disabled */
    protected $hideEnabledField = true;

    /** Строки с контекстным меню, обертка .table и подключение context.js */
    protected $withContextMenu = true;

    public function __construct()
    {
        //клонировать не нужно, так как неизменяемый объект
        $this->location = App::location('@');
    }

    public function setLocation(Location $location, array $context = [])
    {
        $this->location = $location;
        $this->context = $context;
        return $this;
    }

    public static function make(?DataTable $dataTable = null)
    {
        $inst = parent::make();
        $inst->dataTable = $dataTable;
        return $inst;
    }

    /**
     * @param DataTable $dataTable
     */
    public function load($dataTable)
    {
        if ($this->hideEnabledField) {
            $dataTable->getSchema()->forgetField('enabled');
        }
        $this->dataTable = $dataTable;
        return $this;
    }

    /**
     * @return \Pina\Data\Schema
     */
    public function getSchema()
    {
        return $this->dataTable->getSchema();
    }

    protected function drawContent(): string
    {
        $table = $this->makeTable();
        $table->append($this->buildHeader());

        foreach ($this->dataTable as $record) {
            /** @var DataRecord $record */
            $table->append($this->makeRow($record));
        }
        return $table . parent::drawContent();
    }

    protected function buildHeader()
    {
        $header = $this->makeTableRow();

        foreach ($this->dataTable->getSchema()->getIterator() as $field) {
            /** @var Field $field */
            if ($field->isHidden()) {
                continue;
            }
            $header->append($this->makeTableHeaderCell($field)->setText($field->getTitle()));
        }
        return $header;
    }

    /**
     * @return RecordRow
     */
    protected function makeRow(DataRecord $record)
    {
        /** @var RecordRow $row */
        $row = App::make(RecordRow::class);
        $row->load($record);
        if (!$this->withContextMenu) {
            return $row;
        }
        $data = $record->getData();
        if (isset($data['enabled']) && $data['enabled'] != 'Y') {
            $row->addClass('disabled');
        }
        if ($record->getPrimaryKey()) {
            $row->addClass('context');
            $row->setDataAttribute('resource', $this->location->resource('@/:id/context-menu', ['id' => $record->getSinglePrimaryKey()]));
        }
        return $row;
    }

    /**
     * @return Table
     */
    protected function makeTable()
    {
        $table = App::make(Table::class)->addClass('table table-hover');
        if (!$this->withContextMenu) {
            return $table;
        }
        App::assets()->addScript('/vendor/simple-css-styles/src/context/context.js');
        return $table->wrap(new Wrapper('.table'));
    }

    /**
     * @return TableRow
     */
    protected function makeTableRow()
    {
        return App::make(TableRow::class);
    }

    /**
     * @return TableHeaderCell
     */
    protected function makeTableHeaderCell(Field $field)
    {
        return App::make(TableHeaderCell::class);
    }


}