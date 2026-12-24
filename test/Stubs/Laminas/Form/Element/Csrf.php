<?php

declare(strict_types=1);

namespace Laminas\Form\Element;

/** Minimal stub of Laminas' CSRF element: records how it was built, gives a fixed token. */
class Csrf
{
    /** @var array<int, array{name: string, options: array}> */
    public static $created = [];

    public function __construct(string $name, array $options = [])
    {
        self::$created[] = ['name' => $name, 'options' => $options];
    }

    public function getCsrfValidator(): self
    {
        return $this;
    }

    public function getHash(bool $regenerate = false): string
    {
        return $regenerate ? 'regenerated' : 'token"<1>';
    }
}
