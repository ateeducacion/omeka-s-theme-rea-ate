<?php

declare(strict_types=1);

namespace ReaAteTest\Helper\Fake;

/** The view plugins the helpers call: api, themeSetting, translate, url and theme helpers. */
class View
{
    /** @var Api */
    private $api;
    /** @var array */
    private $settings;

    /** @param array $settings Theme settings; a missing key behaves as never saved (null). */
    public function __construct(Api $api, array $settings)
    {
        $this->api = $api;
        $this->settings = $settings;
    }

    public function api(): Api
    {
        return $this->api;
    }

    public function plugin(string $name): object
    {
        $class = 'OmekaTheme\\Helper\\' . $name;
        return new $class();
    }

    /** @return mixed */
    public function themeSetting(string $id)
    {
        return $this->settings[$id] ?? null;
    }

    public function translate(string $text): string
    {
        return $text;
    }

    public function url(...$args): string
    {
        return '/item?' . http_build_query($args[2]['query'] ?? []);
    }
}
