<?php

namespace Pina\Controls\Place;

use Pina\Container\SingletonTrait;
use Pina\Controls\Control;
use Pina\Html;

class Meta extends Control
{

    use SingletonTrait;

    protected $lines = [];

    protected $titleTemplate = '%s';

    protected $jsonLd = [];

    /**
     * @param string $template Шаблон заголовка страницы, %s заменяется на title, например '%s - Мой сайт'
     */
    public function setTitleTemplate(string $template)
    {
        $this->titleTemplate = $template;
        return $this;
    }

    public function set($name, $content)
    {
        $this->lines[$name] = $content;
        return $this;
    }

    /**
     * Добавляет структурированные данные schema.org, например ['@context' => 'https://schema.org', '@type' => 'Article', ...]
     */
    public function addJsonLd(array $data)
    {
        $this->jsonLd[] = $data;
        return $this;
    }

    public function draw(): string
    {
        $r = '';
        foreach ($this->lines as $name => $content) {
            if ($name == 'title') {
                $r .= $this->drawTitle($content);
            } else {
                $r .= $this->drawMetaLine($name, $content);
            }
        }
        foreach ($this->jsonLd as $data) {
            $r .= $this->drawJsonLd($data);
        }
        return $r;
    }

    protected function drawJsonLd(array $data)
    {
        // JSON_HEX_TAG не дает данным закрыть тег script
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
        return Html::tag('script', $json, ['type' => 'application/ld+json']);
    }

    protected function drawMetaLine($name, $content)
    {
        if (empty($content)) {
            return '';
        }
        return Html::tag('meta', '', $this->makeMetaAttributes($name, $content));
    }

    protected function drawTitle($content)
    {
        return Html::tag('title', str_replace('%s', $content, $this->titleTemplate));
    }

    protected function makeMetaAttributes($name, $content)
    {
        $key = $this->resolveNameKey($name);
        return [
            $key => $name,
            'content' => $content,
        ];
    }

    protected function resolveNameKey($name)
    {
        if ($this->isPropertyAttribute($name)) {
            return 'property';
        }
        return 'name';
    }

    protected function isPropertyAttribute($name)
    {
        if (strpos($name, 'og:') === 0 || strpos($name, 'article:') === 0) {
            return true;
        }
        return false;
    }

}