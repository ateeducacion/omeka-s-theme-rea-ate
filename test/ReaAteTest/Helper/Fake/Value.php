<?php

declare(strict_types=1);

namespace ReaAteTest\Helper\Fake;

/** Minimal stand-in for Omeka's ValueRepresentation: a literal, a URI or a linked item. */
class Value
{
    /** @var Item|string */
    private $content;
    /** @var string|null */
    private $uri;
    /** @var string|null */
    private $lang;

    /**
     * @param Item|string $content The linked item, or the literal or URI label.
     * @param string|null $uri Makes it a URI value.
     * @param string|null $lang Null without a language, as in Omeka.
     */
    public function __construct($content, ?string $uri = null, ?string $lang = null)
    {
        $this->content = $content;
        $this->uri = $uri;
        $this->lang = $lang;
    }

    public function lang(): ?string
    {
        return $this->lang;
    }

    public function uri(): ?string
    {
        return $this->uri;
    }

    public function value(): ?string
    {
        return is_string($this->content) ? $this->content : null;
    }

    public function valueResource(): ?Item
    {
        return $this->content instanceof Item ? $this->content : null;
    }

    public function __toString(): string
    {
        // Like Omeka, a URI casts to its label (empty without one) and a linked value to
        // its resource URL.
        return is_string($this->content) ? $this->content : 'http://example.org/api/items/' . $this->content->id();
    }
}
