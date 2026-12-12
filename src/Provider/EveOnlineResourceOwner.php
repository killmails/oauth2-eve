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
        return (int) substr($this->response["sub"], 14);
    }

    /** The character name. */
    public function getName(): string
    {
        return $this->response["name"];
    }

    /** The owner hash. It changes when the character moves to another account. */
    public function getOwner(): string
    {
        return $this->response["owner"];
    }

    /** @return array<string,mixed> The raw token claims */
    public function toArray(): array
    {
        return $this->response;
    }
}
