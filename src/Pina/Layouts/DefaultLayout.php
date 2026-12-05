<?php

namespace Pina\Layouts;

use Exception;
use Pina\App;
use Pina\Config;
use Pina\Controls\ControlContainer;
use Pina\Controls\Nav\Nav;
use Pina\Controls\Place\IconMeta;
use Pina\Controls\Place\Meta;
use Pina\CSRF;
use Pina\Html;
use Pina\Input;
use Pina\Language;
use Pina\Menu\AdminMenu;
use Pina\Menu\MainMenu;
use Pina\Menu\MobileBurger;
use Pina\Menu\RouterSiblingMenu;
use Pina\Menu\SectionMenuComposer;

class DefaultLayout extends ControlContainer
{

    /**
     * @return string
     * @throws Exception
     */
    protected function draw(): string
    {
        $this->loadResources();

        //вначале генерируем тег body, чтобы все контролы внутри body смогли зарегистировать css перед генерацией head
        $body = Html::tag('body', $this->drawBody(), $this->makeAttributes());
        $head = Html::tag('head', $this->drawHead());
        $lang = Language::getCode();
        return '<!DOCTYPE html>' . "\n" . Html::tag('html', $head . $body . $this->drawJs(), $lang ? ['lang' => $lang] : []);
    }

    protected function loadResources()
    {
        App::assets()->addStyle('/vendor/simple-css-styles/vendor/normalize.css');

        App::assets()->addScript('/vendor/simple-css-styles/src/pn.js');
        App::assets()->addScript('/vendor/simple-css-styles/src/zz.js');
        App::assets()->addScript('/vendor/simple-css-styles/src/ajax.js');

        App::assets()->addScript('/vendor/simple-css-styles/src/form/form.js');
        App::assets()->addScript('/vendor/simple-css-styles/src/overlay/overlay.js');
        App::assets()->addScript('/vendor/simple-css-styles/src/form/textarea.js');
    }

    /**
     * @return string
     * @throws Exception
     */
    protected function drawBody()
    {
        return $this->drawHeader()
            . $this->drawSectionMenu()
            . $this->drawPageHeader()
            . $this->drawContent()
            . $this->drawFooter();
    }

    /**
     * @return string
     * @throws Exception
     */
    protected function drawHeader()
    {
        return $this->drawAdminMenu() . $this->drawSystemAlert() . Html::nest('header/.container', $this->drawMainMenu());
    }

    protected function drawAdminMenu()
    {
        $menu = strval(AdminMenu::load());
        return $menu ? Html::nest('.admin-menu/.container', $menu) : '';
    }

    protected function drawMainMenu()
    {
        return clone App::load(MainMenu::class) . $this->drawMobileBurger();
    }

    protected function drawMobileBurger()
    {
        /** @var Nav $burger */
        $burger = App::make(MobileBurger::class);

        /** @var MainMenu $mainMenu */
        $mainMenu = clone App::load(MainMenu::class);
        $mainMenu->removeClass('bar');
        $mainMenu->removeClass('desktop');
        $mainMenu->addClass('columned');

        $burger->prependDropdown('☰', $mainMenu);

        return $burger;
    }

    protected function drawSystemAlert()
    {
        $alert = $_ENV['system_alert'] ?? '';
        if (empty($alert)) {
            return '';
        }

        return Html::nest('.alert alert-danger/.container', $alert);
    }

    /**
     * @return string
     * @throws Exception
     */
    protected function drawPageHeader()
    {
        $title = App::place('page_header')->make();
        if (empty($title)) {
            return '';
        }
        $menu = strval(App::load(RouterSiblingMenu::class));
        if (empty($menu)) {
            $breadcrumb = App::place('breadcrumb')->make();
            $menu = $breadcrumb ? Html::nest('nav.breadcrumbs', $breadcrumb) : '';
        }

        return Html::zz(
            '.page-header(.container(%+h1%))',
            $menu,
            $title
        );
    }

    protected function drawSectionMenu()
    {
        $composer = SectionMenuComposer::load();
        $menu = $composer->resolve(Input::getResource());
        $menu->addClass('bar');
        $r = strval($menu);
        return $r ? Html::nest('.section-header/.container', $r) : '';
    }

    /**
     * @return string
     * @throws Exception
     */
    protected function drawFooter()
    {
        $domain = Config::get('app', 'host');
        return Html::zz(
            'footer(.container(a[href=/]%+%))',
            $domain,
            $this->drawCopyright()
        );
    }

    protected function drawCopyright()
    {
        return Html::nest('span.copyright', '© 2007-' . date('Y') . ' Alex Yashin');
    }

    protected function drawHead()
    {
        return $this->drawMeta()
            . $this->drawIcon()
            . $this->drawCss()
            . $this->drawHeadCounters();
    }

    protected function drawMeta()
    {
        return $this->drawCharset()
            . $this->drawCanonical()
            . $this->drawContentMeta()
            . $this->drawBrowserMeta()
            . $this->drawCSRFMeta();
    }

    protected function drawCharset()
    {
        return $this->drawMetaLine(['charset' => 'UTF-8']);
    }

    protected function drawCanonical()
    {
        $resource = App::place('canonical')->make();
        if (empty($resource)) {
            return '';
        }

        return Html::tag('link', '', ['rel' => 'canonical', 'href' => App::link($resource)]);
    }

    protected function drawContentMeta()
    {
        return App::load(Meta::class);
    }

    protected function drawBrowserMeta()
    {
        return
            $this->drawMetaLine(['http-equiv' => 'X-UA-Compatible', 'content' => 'IE=edge'])
            . $this->drawMetaLine(
                [
                    'name' => "viewport",
                    'content' => "width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0"
                ]
            );
    }

    protected function drawCSRFMeta()
    {
        return $this->drawMetaLine(['name' => 'csrf-token', 'content' => CSRF::token()]);
    }

    protected function drawMetaLine($attributes)
    {
        if ((!empty($attributes['name']) || !empty($attributes['property'])) && empty($attributes['content'])) {
            return '';
        }
        return Html::tag('meta', '', $attributes);
    }

    protected function drawIcon()
    {
        return App::load(IconMeta::class);
    }

    protected function drawHeadCounters()
    {
        return '';
    }

    protected function drawCss()
    {
        App::assets()->addStyleContent(App::place('styles'));
        return App::assets()->fetch('css');
    }

    protected function drawJs()
    {
        App::assets()->addScriptContent(App::place('scripts'));
        return App::assets()->fetch('js');
    }

}