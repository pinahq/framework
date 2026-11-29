<?php

use PHPUnit\Framework\TestCase;
use Pina\App;
use Pina\Controls\Record\FilterForm;
use Pina\Controls\Record\PopupFilterForm;
use Pina\Data\DataRecord;
use Pina\Data\Schema;
use Pina\Http\RichEndpoint;
use Pina\Types\StringType;

class FilterFormTest extends TestCase
{

    protected function setUp(): void
    {
        App::init(__DIR__ . '/config');
    }

    private function record(): DataRecord
    {
        $schema = new Schema();
        $schema->add('search', 'Search', StringType::class);
        return new DataRecord(['search' => 'abc'], $schema);
    }

    public function testFilterFormIsPlainVisibleForm()
    {
        $html = (string)App::make(FilterForm::class)->load($this->record());
        $this->assertStringStartsWith('<form class="', $html);
        $this->assertStringNotContainsString('popup', $html);
        $this->assertStringNotContainsString('data-toggle-modal', $html);
    }

    public function testPopupFilterFormShowsPreviewAndHiddenForm()
    {
        $form = App::make(PopupFilterForm::class)->load($this->record());
        $html = (string)$form;
        $cl = $form->getFormClass();
        $this->assertStringStartsWith(
            '<a class="btn" href="#" data-toggle-modal=".' . $cl . '"><i class="fa fa-search"></i><span> Поиск &quot;Search: abc&quot;</span></a>',
            $html
        );
        $this->assertStringContainsString('<form class="' . $cl . ' form popup popup-dialog popup-wide"', $html);
        $this->assertStringContainsString('<h3>Поиск</h3>', $html);
    }

    public function testPopupFilterFormEscapesQueryValues()
    {
        $schema = new Schema();
        $schema->add('search', 'Search', StringType::class);
        $record = new DataRecord(['search' => '<script>alert(1)</script>'], $schema);
        $html = (string)App::make(PopupFilterForm::class)->load($record);
        $preview = substr($html, 0, strpos($html, '</a>'));
        $this->assertStringNotContainsString('<script>', $preview);
        $this->assertStringContainsString('&lt;script&gt;', $preview);
    }

    public function testCreateFilterFormFollowsContainer()
    {
        $endpoint = new class extends RichEndpoint {
            public function filterForm()
            {
                return $this->createFilterForm();
            }
        };

        $this->assertSame(FilterForm::class, get_class($endpoint->filterForm()));

        App::container()->set(FilterForm::class, PopupFilterForm::class);
        $this->assertInstanceOf(PopupFilterForm::class, $endpoint->filterForm());
    }

}
