<?php

namespace Killmails\OAuth2\Client\Provider;

use League\OAuth2\Client\Provider\ResourceOwnerInterface;

class EveOnlineResourceOwner implements ResourceOwnerInterface
{
    /**
     * @param array<string,mixed> $response
     */
    public function __construct(protected readonly array $response = []) {}

    /** The character ID, read from a subject like `CHARACTER:EVE:<id>`. */
    public function getId(): int
    {
        $parts = explode(":", $this->claim("sub"));

        return (int) end($parts);
    }

    /** The character name. */
    public function getName(): string
    {
        return $this->claim("name");
    }

    /** The owner hash. It changes when the character moves to another account. */
    public function getOwner(): string
    {
        return $this->claim("owner");
    }

    /** @return array<string,mixed> The raw token claims */
    public function toArray(): array
    {
        return $this->response;
    }

    /** A string claim, or an empty string if it is missing. */
    private function claim(string $name): string
    {
        $value = $this->response[$name] ?? "";

        return is_scalar($value) ? (string) $value : "";
    }
}
