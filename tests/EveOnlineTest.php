<?php

use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\SignatureInvalidException;
use GuzzleHttp\Psr7\Response;
use Killmails\OAuth2\Client\Provider\EveOnline;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Token\AccessToken;

/** @param array<string,mixed> $claims */
function signedToken(array $claims): AccessToken
{
    $key = file_get_contents(__DIR__ . "/fixtures/private.pem");
    $jwt = JWT::encode($claims, $key, "RS256", "JWT-Signature-Key");

    return new AccessToken(["access_token" => $jwt]);
}

beforeEach(function (): void {
    $this->provider = new EveOnline([
        "clientId" => "client_id",
        "clientSecret" => "client_secret",
        "redirectUri" => "https://example.com/callback",
    ]);
});

it("sends the user to EVE SSO with space-separated scopes", function (): void {
    $url = $this->provider->getAuthorizationUrl([
        "scope" => ["publicData", "esi-killmails.read_killmails.v1"],
    ]);
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    expect($url)->toStartWith("https://login.eveonline.com/v2/oauth/authorize?")
        ->and($query["scope"])->toBe("publicData esi-killmails.read_killmails.v1");
});

it("exchanges the code at the EVE SSO token endpoint", function (): void {
    $history = new ArrayObject();
    $this->provider->setHttpClient(mockClient([json(["access_token" => "token"])], $history));

    $token = $this->provider->getAccessToken("authorization_code", ["code" => "code"]);

    $request = $history[0]["request"];
    parse_str((string) $request->getBody(), $body);

    expect($token->getToken())->toBe("token")
        ->and($request->getMethod())->toBe("POST")
        ->and((string) $request->getUri())->toBe("https://login.eveonline.com/v2/oauth/token")
        ->and($body)->toMatchArray(["grant_type" => "authorization_code", "code" => "code"]);
});

it("throws when the SSO returns an error", function (Response $response, string $message): void {
    $this->provider->setHttpClient(mockClient([$response]));

    expect(fn() => $this->provider->getAccessToken("authorization_code", ["code" => "code"]))
        ->toThrow(IdentityProviderException::class, $message);
})->with([
    "with a description" => [
        json(["error" => "invalid_grant", "error_description" => "Code expired."], 400),
        "Code expired.",
    ],
    "without a description, as ESI sends" => [
        json(["error" => "Character not found"], 404),
        "Character not found",
    ],
    "with HTTP 200" => [json(["error" => "invalid_request"]), "invalid_request"],
    "as an HTML page" => [new Response(401, [], "<html>Unauthorized</html>"), "Unauthorized"],
    "with a status that has no reason phrase" => [new Response(420, [], ""), "HTTP 420"],
]);

it("sends the access token as a bearer header, as ESI requires", function (): void {
    $request = $this->provider->getAuthenticatedRequest(
        "GET",
        "https://esi.evetech.net/latest/status/",
        new AccessToken(["access_token" => "token"]),
    );

    expect($request->getHeaderLine("Authorization"))->toBe("Bearer token");
});

describe("resource owner", function (): void {
    beforeEach(function (): void {
        $this->history = new ArrayObject();
        $jwks = new Response(200, [], file_get_contents(__DIR__ . "/fixtures/jwks.json"));
        $this->provider->setHttpClient(mockClient([$jwks], $this->history));

        $this->claims = [
            "sub" => "CHARACTER:EVE:2112625428",
            "name" => "Mock Pilot",
            "owner" => "owner_hash",
            "scp" => ["publicData"],
            "iss" => "https://login.eveonline.com",
            "aud" => ["client_id", "EVE Online"],
            "exp" => time() + 1200,
        ];
    });

    it("verifies the token with the SSO's keys and reads the character", function (): void {
        $owner = $this->provider->getResourceOwner(signedToken($this->claims));

        expect((string) $this->history[0]["request"]->getUri())
            ->toBe("https://login.eveonline.com/oauth/jwks")
            ->and($owner->getId())->toBe(2112625428)
            ->and($owner->getName())->toBe("Mock Pilot")
            ->and($owner->getOwner())->toBe("owner_hash")
            ->and($owner->getScopes())->toBe(["publicData"]);
    });

    it("accepts every issuer the SSO uses", function (string $issuer): void {
        $token = signedToken(["iss" => $issuer] + $this->claims);

        expect($this->provider->getResourceOwner($token)->getId())->toBe(2112625428);
    })->with([
        "https://login.eveonline.com/",
        "https://login.eveonline.com",
        "login.eveonline.com",
    ]);

    it("rejects a token from another issuer", function (): void {
        $token = signedToken(["iss" => "https://login.example.com"] + $this->claims);

        $this->provider->getResourceOwner($token);
    })->throws(UnexpectedValueException::class, "Invalid token issuer");

    it("rejects a token meant for another audience", function (array $audience): void {
        $this->provider->getResourceOwner(signedToken(["aud" => $audience] + $this->claims));
    })
        ->with([
            "another client" => [["other_client", "EVE Online"]],
            "without EVE Online" => [["client_id"]],
        ])
        ->throws(UnexpectedValueException::class, "Invalid token audience");

    it("rejects a token without an expiry", function (): void {
        $claims = $this->claims;
        unset($claims["exp"]);

        $this->provider->getResourceOwner(signedToken($claims));
    })->throws(UnexpectedValueException::class, "Token has no expiry");

    it("rejects an expired token", function (): void {
        $this->provider->getResourceOwner(signedToken(["exp" => time() - 60] + $this->claims));
    })->throws(ExpiredException::class);

    it("rejects a token whose claims were changed after signing", function (): void {
        [$header, , $signature] = explode(".", signedToken($this->claims)->getToken());
        $payload = JWT::urlsafeB64Encode(json_encode(["sub" => "CHARACTER:EVE:1"] + $this->claims));
        $forged = new AccessToken(["access_token" => "{$header}.{$payload}.{$signature}"]);

        $this->provider->getResourceOwner($forged);
    })->throws(SignatureInvalidException::class);
});
