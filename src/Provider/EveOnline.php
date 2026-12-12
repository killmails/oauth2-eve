<?php

namespace Killmails\OAuth2\Client\Provider;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use League\OAuth2\Client\Provider\AbstractProvider;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Token\AccessToken;
use League\OAuth2\Client\Tool\BearerAuthorizationTrait;
use Psr\Http\Message\ResponseInterface;
use stdClass;
use UnexpectedValueException;

class EveOnline extends AbstractProvider
{
    use BearerAuthorizationTrait;

    /** Values the SSO uses for the `iss` claim of an access token. */
    public const ISSUERS = [
        "https://login.eveonline.com/",
        "https://login.eveonline.com",
        "login.eveonline.com",
    ];

    /** Audience value every access token has besides the client ID. */
    public const AUDIENCE = "EVE Online";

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

    /**
     * Verifies the access token and reads the character from its claims.
     *
     * @param array<string,mixed> $response The JWKS returned by the SSO
     *
     * @throws UnexpectedValueException If the token is invalid, expired or for another client
     */
    protected function createResourceOwner(
        array $response,
        AccessToken $token,
    ): EveOnlineResourceOwner {
        $jwt = JWT::decode($token->getToken(), JWK::parseKeySet($response));

        $this->verifyClaims($jwt);

        return new EveOnlineResourceOwner([
            "sub" => $jwt->sub ?? null,
            "name" => $jwt->name ?? null,
            "owner" => $jwt->owner ?? null,
            "scp" => (array) ($jwt->scp ?? []),
        ]);
    }

    /**
     * Checks that the token expires, and that the SSO issued it to this client.
     *
     * @throws UnexpectedValueException If the expiry is missing, or the issuer or audience is wrong
     */
    protected function verifyClaims(stdClass $jwt): void
    {
        if (!isset($jwt->exp)) {
            throw new UnexpectedValueException("Token has no expiry");
        }

        if (!in_array($jwt->iss ?? null, self::ISSUERS, true)) {
            throw new UnexpectedValueException("Invalid token issuer");
        }

        $audience = (array) ($jwt->aud ?? []);

        if (
            !in_array($this->clientId, $audience, true) ||
            !in_array(self::AUDIENCE, $audience, true)
        ) {
            throw new UnexpectedValueException("Invalid token audience");
        }
    }
}
