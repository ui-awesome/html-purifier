<?php

declare(strict_types=1);

namespace uiawesome\html\purifier;

use function strtolower;

/**
 * Represents one component value of a parsed CSS text, with its escapes decoded.
 */
final readonly class CssNode
{
    /**
     * Describes a component value by its type, its decoded content and what it contains.
     *
     * @param CssNodeType $type Kind of component value.
     * @param string $value Decoded content; its meaning depends on the type.
     * @param string $unit Unit of a number, empty for any other type.
     * @param array $children Content of a block or arguments of a function.
     *
     * @phpstan-param list<self> $children
     */
    public function __construct(
        public CssNodeType $type,
        public string $value = '',
        public string $unit = '',
        public array $children = [],
    ) {}

    /**
     * Returns whether the node has a type and a value.
     *
     * @param CssNodeType $type Expected type.
     * @param string $value Expected value in lowercase, compared case-insensitively.
     *
     * @return bool `true` if both match, `false` otherwise.
     */
    public function matches(CssNodeType $type, string $value): bool
    {
        return $this->type === $type && strtolower($this->value) === $value;
    }
}
