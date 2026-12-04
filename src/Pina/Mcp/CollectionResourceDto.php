<?php

namespace Pina\Mcp;

/**
 * Описание ресурса системы, доступного через MCP: коллекция данных, права доступа и ссылка на карточку
 */
class CollectionResourceDto
{
    private string $collectionClass;
    private string $permissionResource;
    private string $urlPattern;
    private ?RecordIdResolverInterface $idResolver;

    /**
     * @param string $collectionClass класс-наследник Pina\Data\DataCollection
     * @param string $permissionResource ресурс роутера, права на который проверяются перед вызовом
     * @param string $urlPattern шаблон ссылки на карточку записи, например tasks/:id
     */
    public function __construct(
        string $collectionClass,
        string $permissionResource,
        string $urlPattern,
        ?RecordIdResolverInterface $idResolver = null
    ) {
        $this->collectionClass = $collectionClass;
        $this->permissionResource = $permissionResource;
        $this->urlPattern = $urlPattern;
        $this->idResolver = $idResolver;
    }

    public function getCollectionClass(): string
    {
        return $this->collectionClass;
    }

    public function getPermissionResource(): string
    {
        return $this->permissionResource;
    }

    public function getUrlPattern(): string
    {
        return $this->urlPattern;
    }

    public function getIdResolver(): ?RecordIdResolverInterface
    {
        return $this->idResolver;
    }
}
