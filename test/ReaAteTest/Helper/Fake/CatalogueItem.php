<?php

declare(strict_types=1);

namespace ReaAteTest\Helper\Fake;

/** An item as the catalogue templates see it, with what Omeka's ACL allows on it. */
class CatalogueItem extends Item
{
    /** @var string[] */
    private $allowed;

    /** @param string[] $allowed Privileges the current user has: update, delete. */
    public function __construct(int $id, string $title, array $values = [], array $allowed = [])
    {
        parent::__construct($id, $title, $values);
        $this->allowed = $allowed;
    }

    public function userIsAllowed(string $privilege): bool
    {
        return in_array($privilege, $this->allowed, true);
    }

    public function displayDescription(): string
    {
        return '';
    }

    public function created(): \DateTime
    {
        return new \DateTime('-3 days');
    }

    public function thumbnailDisplayUrl(string $type): ?string
    {
        return null;
    }

    public function resourceClass(): object
    {
        return new class {
            public function term(): string
            {
                return 'lrmi:LearningResource';
            }
        };
    }

    public function itemSets(): array
    {
        return [];
    }

    public function primaryMedia(): ?object
    {
        return null;
    }

    public function link(string $text): string
    {
        return '<a href="' . $this->siteUrl() . '">' . htmlspecialchars($text, ENT_QUOTES) . '</a>';
    }
}
