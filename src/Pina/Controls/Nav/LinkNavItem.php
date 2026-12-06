<?php


namespace Pina\Controls\Nav;


use Pina\Access;
use Pina\App;
use Pina\Html;
use Pina\Url;

class LinkNavItem extends NavItem
{

    protected $link = '';
    protected $newPage = null;

    public function load(string $title, string $link)
    {
        $this->title = $title;
        $this->link = $link;
    }

    public function setNewPage(?bool $newPage = true)
    {
        $this->newPage = $newPage;
    }

    public function getLink()
    {
        return $this->link;
    }

    protected function isPermitted(): bool
    {
        if (!Url::isLocal($this->link)) {
            return true;
        }

        return App::access()->isPermitted(parse_url($this->link, PHP_URL_PATH) ?? '');
    }

    protected function draw(): string
    {
        if (!$this->isPermitted()) {
            return '';
        }

        $content = $this->drawContent();

        return Html::li(Html::a($content, $this->link, $this->makeLinkAttributes()), $this->makeAttributes());
    }

    protected function makeLinkAttributes()
    {
        $options = [];
        if ($this->isExternalLink()) {
            $options['target'] = '_blank';
        }
        return $options;
    }

    protected function isExternalLink()
    {
        if (!is_null($this->newPage) && $this->newPage) {
            return true;
        }

        return !Url::isLocal($this->link);
    }

}