<?php

use PHPUnit\Framework\TestCase;
use Pina\App;
use Pina\Controls\Components\Alert;
use Pina\Controls\ErrorPage;
use Pina\Controls\Nav\DropdownMenu;
use Pina\Controls\RawHtml;
use Pina\Controls\Place\Meta;
use Pina\Data\Schema;
use Pina\Http\BodilessResponse;
use Pina\Http\Location;
use Pina\Http\Url;
use Pina\Layouts\DefaultLayout;
use Pina\Menu\AdminMenu;
use Pina\Processors\CollectionItemLinkProcessor;
use Pina\Types\StringType;

class ExtractedControlsTest extends TestCase
{

    protected function setUp(): void
    {
        App::init(__DIR__ . '/config');
    }

    public function testCollectionItemLinkProcessorParams()
    {
        $schema = new Schema();
        $schema->add('id', 'ID', StringType::class);
        $schema->add('title', 'Title', StringType::class);
        $location = new Location('items', new Url('http://test.local/'));

        $plain = new CollectionItemLinkProcessor($schema, $location, ['title']);
        $this->assertEquals(
            ['id' => 5, 'title' => '<a href="http://test.local/items/5">A</a>'],
            $plain(['id' => 5, 'title' => 'A'], ['id' => 5, 'title' => 'A'])
        );

        $edit = new CollectionItemLinkProcessor($schema, $location, ['title'], [], ['display' => 'edit']);
        $this->assertEquals(
            ['id' => 5, 'title' => '<a href="http://test.local/items/5?display=edit">A</a>'],
            $edit(['id' => 5, 'title' => 'A'], ['id' => 5, 'title' => 'A'])
        );
    }

    public function testErrorPageTexts()
    {
        $page = new ErrorPage();
        $page->load('404 Not Found');
        $this->assertEquals('Страница не найдена', (string)$page);
        $page->load('403 Forbidden');
        $this->assertEquals('Доступ запрещен', (string)$page);
        $page->load('500 Internal Server Error');
        $this->assertEquals('Ошибка загрузки страницы', (string)$page);
        $page->load('418 I\'m a teapot');
        $this->assertEquals('418 I\'m a teapot', (string)$page);

        $custom = new class extends ErrorPage {
            protected function forbiddenText(): string
            {
                return 'login form';
            }
        };
        $custom->load('403 Forbidden');
        $this->assertEquals('login form', (string)$custom);
    }

    public function testDropdownMenu()
    {
        $menu = new class extends DropdownMenu {
            protected function getTitle(): string
            {
                return 'Title';
            }
        };
        $this->assertEquals('', (string)$menu);

        $item = new RawHtml();
        $item->setText('<li>Item</li>');
        $menu->append($item);
        $this->assertEquals(
            '<li class="dropdown"><a href="#">Title</a><div class="dropdown-menu"><ul class="nav"><li>Item</li></ul></div></li>',
            (string)$menu
        );
    }

    public function testAdminMenuAboveHeader()
    {
        $layout = new class extends DefaultLayout {
            public function header(): string
            {
                return $this->drawHeader();
            }
        };
        $this->assertStringStartsWith('<header>', $layout->header());

        $item = new RawHtml();
        $item->setText('<li>Admin</li>');
        AdminMenu::load()->append($item);
        $this->assertStringStartsWith(
            '<div class="admin-menu"><div class="container"><ul class="bar nav"><li>Admin</li></ul></div></div><header>',
            $layout->header()
        );
    }

    public function testMetaTitleTemplate()
    {
        $meta = new Meta();
        $meta->set('title', 'Page');
        $this->assertEquals('<title>Page</title>', (string)$meta);

        $meta->setTitleTemplate('%s - Site');
        $this->assertEquals('<title>Page - Site</title>', (string)$meta);
    }

    public function testAlert()
    {
        $alert = new Alert();
        $this->assertEquals('', (string)$alert);

        $alert->setText('<b>Done</b>')->setStyle(Alert::STYLE_SUCCESS);
        $this->assertEquals('<div class="alert alert-success">&lt;b&gt;Done&lt;/b&gt;</div>', (string)$alert);
    }

    public function testBodilessResponse()
    {
        $this->assertEquals(202, BodilessResponse::accepted()->getStatusCode());
        $response = BodilessResponse::methodNotAllowed('POST');
        $this->assertEquals(405, $response->getStatusCode());
        $this->assertEquals(['Allow' => 'POST'], $response->getHeaders());
    }

}
