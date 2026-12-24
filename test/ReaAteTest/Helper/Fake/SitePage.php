<?php

declare(strict_types=1);

namespace ReaAteTest\Helper\Fake;

/** Like Omeka's SitePageRepresentation, it has title() and no displayTitle(). */
class SitePage
{
    /** @var string */
    private $title;

    public function __construct(string $title)
    {
        $this->title = $title;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function link(string $text): string
    {
        return '<a href="/page">' . htmlspecialchars($text, ENT_QUOTES) . '</a>';
    }
}
