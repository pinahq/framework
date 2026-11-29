<?php

namespace Pina\Controls\Record;

use Pina\Controls\RawHtml;

class BreadcrumbView extends LinkedListView
{

    public function __construct()
    {
        $this->addClass('nav bar');
    }

    protected function makeItem($record)
    {
        $link = $record->getMeta('link');
        if (empty($link)) {
            return new RawHtml();
        }
        return parent::makeItem($record);
    }

}
