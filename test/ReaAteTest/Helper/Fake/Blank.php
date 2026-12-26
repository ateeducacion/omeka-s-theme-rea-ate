<?php

declare(strict_types=1);

namespace ReaAteTest\Helper\Fake;

/** Answers any call with itself and prints nothing: the view plugins a test does not care about. */
class Blank implements \IteratorAggregate
{
    public function __call(string $name, array $arguments): self
    {
        return $this;
    }

    public function __invoke(...$arguments): self
    {
        return $this;
    }

    public function getTotalCount(): int
    {
        return 0;
    }

    public function getTotalResults(): int
    {
        return 0;
    }

    public function getIterator(): \Iterator
    {
        return new \EmptyIterator();
    }

    public function __toString(): string
    {
        return '';
    }
}
