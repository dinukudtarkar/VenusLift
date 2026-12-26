<?php

namespace App\DTOs;

final readonly class UserData
{
    private function __construct(private array $attributes) {}

    public static function fromValidated(array $attributes): self
    {
        return new self($attributes);
    }

    public function toArray(): array
    {
        return $this->attributes;
    }
}
