<?php

declare(strict_types=1);

namespace ReaAteTest\Helper\Fake;

/**
 * Renders the theme's real templates without Omeka: enough of the PHP renderer to
 * check which markup a template prints for given data.
 *
 * The theme helpers are the real ones. Escaping, translate, partial, url and the
 * settings behave as in Omeka; any other view plugin is a Blank unless given.
 */
class Renderer
{
    /** @var array<string, callable> */
    private $plugins;
    /** @var array<string, object> */
    private $helpers = [];
    /** @var array */
    private $settings;

    /**
     * @param array<string, callable> $plugins View plugins, by name.
     * @param array $settings Theme settings; a missing key behaves as never saved.
     */
    public function __construct(array $plugins = [], array $settings = [])
    {
        $this->settings = $settings;
        $escape = static function ($value): string {
            if (is_array($value)) {
                // The real escaper throws as well: that was the 500 error of odd queries.
                throw new \InvalidArgumentException('Array provided to Escape helper');
            }
            return htmlspecialchars((string) $value, ENT_QUOTES);
        };
        $this->plugins = $plugins + [
            'escapeHtml' => $escape,
            'escapeHtmlAttr' => $escape,
            'translate' => static fn ($text): string => (string) $text,
            'themeSetting' => fn (string $id, $default = null) => $this->settings[$id] ?? $default,
            'siteSetting' => static fn (string $id, $default = null) => $default,
            'lang' => static fn (): string => 'es',
            'assetUrl' => static fn (string $file): string => '/asset/' . $file,
            'url' => static fn (?string $route = null, ...$args): string
                => $route === 'admin' ? '/admin' : '/s/demo/item',
            'currentSite' => static fn (): Blank => new class extends Blank {
                public function id(): int
                {
                    return 1;
                }
            },
            'thumbnail' => static fn (): string => '',
            'hyperlink' => static fn (string $text, string $url): string
                => '<a href="' . $escape($url) . '">' . $escape($text) . '</a>',
            'partial' => fn (string $name, array $vars = []): string => $this->render($name, $vars),
            'getHelperPluginManager' => fn (): self => $this,
        ];
    }

    /** @param string $template Path below view/, without the extension. */
    public function render(string $template, array $vars = []): string
    {
        $render = function (string $templateFile, array $templateVars): string {
            extract($templateVars);
            ob_start();
            try {
                include $templateFile;
                return (string) ob_get_contents();
            } finally {
                ob_end_clean();
            }
        };

        return $render->call($this, dirname(__DIR__, 4) . '/view/' . $template . '.phtml', $vars);
    }

    public function plugin(string $name): callable
    {
        if (isset($this->plugins[$name])) {
            return $this->plugins[$name];
        }
        $class = 'OmekaTheme\\Helper\\' . ucfirst($name);
        if (!isset($this->helpers[$name])) {
            $this->helpers[$name] = class_exists($class) ? (new $class())->setView($this) : new Blank();
        }
        return $this->helpers[$name];
    }

    public function get(string $name): callable
    {
        return $this->plugin($name);
    }

    public function has(string $name): bool
    {
        return isset($this->plugins[$name]);
    }

    /** @return mixed */
    public function __call(string $name, array $arguments)
    {
        return $this->plugin($name)(...$arguments);
    }
}
