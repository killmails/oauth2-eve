<?php

namespace Killmails\OAuth2\Client\Provider;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use League\OAuth2\Client\Provider\AbstractProvider;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Token\AccessToken;
use League\OAuth2\Client\Tool\BearerAuthorizationTrait;
use Psr\Http\Message\ResponseInterface;

class EveOnline extends AbstractProvider
{
    use BearerAuthorizationTrait;

    /** The SSO page where the user logs in and approves the requested scopes. */
    public function getBaseAuthorizationUrl(): string
    {
        return "https://login.eveonline.com/v2/oauth/authorize";
    }

    /**
     * The SSO endpoint that swaps an authorization code or refresh token for tokens.
     *
     * @param array<string,mixed> $params
     */
    public function getBaseAccessTokenUrl(array $params): string
    {
        return "https://login.eveonline.com/v2/oauth/token";
    }

    /** The SSO's public keys, used to verify the access token. EVE has no user-info endpoint. */
    public function getResourceOwnerDetailsUrl(AccessToken $token): string
    {
        return "https://login.eveonline.com/oauth/jwks";
    }

    /** @return list<string> No scopes. Pass the ones you need to getAuthorizationUrl(). */
    protected function getDefaultScopes(): array
    {
        return [];
    }

    /** EVE SSO expects scopes separated by spaces. */
    protected function getScopeSeparator(): string
    {
        return " ";
    }

    /**
     * Throws when the SSO answers with an HTTP error or an `error` field.
     *
     * @param array<string,mixed>|string $data The decoded JSON body, or the raw text
     *
     * @throws IdentityProviderException
     */
    protected function checkResponse(ResponseInterface $response, $data): void
    {
        $status = $response->getStatusCode();
        $body = is_array($data) ? $data : [];
        $error = $body["error"] ?? null;

        if ($status < 400 && $error === null) {
            return;
        }

        $description = $body["error_description"] ?? null;

        $message = match (true) {
            is_string($description) => $description,
            is_string($error) => $error,
            default => $response->getReasonPhrase() ?: "HTTP {$status}",
        };

        throw new IdentityProviderException($message, $status, $data);
    }

    protected function createResourceOwner(
        array $response,
        AccessToken $token,
    ): EveOnlineResourceOwner {
        $jwt = JWT::decode($token, JWK::parseKeySet($response));

        return new EveOnlineResourceOwner([
            "sub" => $jwt->sub,
            "name" => $jwt->name,
            "owner" => $jwt->owner,
        ]);
    }
}
