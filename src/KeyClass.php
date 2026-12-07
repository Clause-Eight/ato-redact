<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact;

final class KeyClass
{
    public function __construct(
        public readonly string $category,
        public readonly ?string $special = null,
    ) {
    }

    /** The token kind: the Art. 9 category for special-category data, the data category otherwise. */
    public function kind(): string
    {
        return $this->special ?? $this->category;
    }
}
