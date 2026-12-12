# EVE Online provider for OAuth 2.0 Client

[![Release](https://img.shields.io/github/v/release/killmails/oauth2-eve?style=flat-square)](https://github.com/killmails/oauth2-eve/releases)
[![License](https://img.shields.io/badge/license-MIT-green?style=flat-square)](LICENSE)
[![Tests](https://img.shields.io/github/actions/workflow/status/killmails/oauth2-eve/tests.yaml?branch=main&label=tests&style=flat-square)](https://github.com/killmails/oauth2-eve/actions/workflows/tests.yaml)
[![Packagist Downloads](https://img.shields.io/packagist/dt/killmails/oauth2-eve?style=flat-square)](https://packagist.org/packages/killmails/oauth2-eve)

This package adds [EVE Online SSO](https://developers.eveonline.com/docs/services/sso/) support to the PHP League's [OAuth 2.0 Client](https://github.com/thephpleague/oauth2-client).

EVE SSO does not have a user-info endpoint. The character's details are inside the access token, which is a signed JWT. This provider downloads the SSO's public keys (JWKS), checks the token's signature, expiry, issuer and audience, and then reads the character from the token's claims.

## Requirements

- PHP 8.3 or later, with the `openssl` extension
- An application on the [EVE Developers portal](https://developers.eveonline.com/applications). The portal gives you the client ID and secret key, and you set the callback URL there.

## Installation

```sh
composer require killmails/oauth2-eve
```

## Usage

Use `Killmails\OAuth2\Client\Provider\EveOnline` the same way as any other League provider.

### Authorization code flow

```php
use Killmails\OAuth2\Client\Provider\EveOnline;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;

session_start();

$sso = new EveOnline([
    'clientId' => getenv('EVE_CLIENT_ID'),
    'clientSecret' => getenv('EVE_CLIENT_SECRET'),
    'redirectUri' => 'https://example.com/callback',
]);

if (!isset($_GET['code'])) {
    // Step 1: send the user to EVE SSO.
    $url = $sso->getAuthorizationUrl([
        'scope' => ['publicData'],
    ]);

    $_SESSION['oauth2state'] = $sso->getState();

    header('Location: '.$url);
    exit;
}

// Step 2: check the state to protect against CSRF.
if (!isset($_GET['state'], $_SESSION['oauth2state']) || !hash_equals($_SESSION['oauth2state'], $_GET['state'])) {
    unset($_SESSION['oauth2state']);
    exit('Invalid state');
}

unset($_SESSION['oauth2state']);

try {
    // Step 3: swap the authorization code for tokens.
    $token = $sso->getAccessToken('authorization_code', [
        'code' => $_GET['code'],
    ]);

    // Step 4: verify the token and read the character from it.
    $character = $sso->getResourceOwner($token);

    printf('Hello, %s (%d)', $character->getName(), $character->getId());
} catch (IdentityProviderException $e) {
    // The SSO returned an error, for example an expired or reused code.
    exit('SSO error: '.$e->getMessage());
} catch (UnexpectedValueException $e) {
    // The access token failed the signature, expiry, issuer or audience check.
    exit('Invalid token: '.$e->getMessage());
}
```

If the SSO serves a broken key set, php-jwt throws `DomainException` or `InvalidArgumentException` instead. That is an SSO outage, not a bad token, so the example lets it propagate.

### Scopes

Pass the [ESI scopes](https://developers.eveonline.com/docs/services/esi/overview/#authentication) your application needs when you build the authorization URL. The provider joins them with spaces, as EVE SSO expects.

```php
$url = $sso->getAuthorizationUrl([
    'scope' => [
        'esi-killmails.read_killmails.v1',
        'esi-characters.read_corporation_roles.v1',
    ],
]);
```

The provider requests no scopes by default. You must also enable each scope for your application on the developers portal.

### The character

`getResourceOwner()` returns an `EveOnlineResourceOwner`:

| Method        | Returns                                                                                                                                  |
| ------------- | ---------------------------------------------------------------------------------------------------------------------------------------- |
| `getId()`     | The character ID, as an `int`                                                                                                            |
| `getName()`   | The character name                                                                                                                       |
| `getOwner()`  | The owner hash. It changes when the character moves to another account, so compare it to the stored hash before you trust stored tokens. |
| `getScopes()` | The scopes the character granted, as a list of strings                                                                                   |
| `toArray()`   | The `sub`, `name`, `owner` and `scp` claims as an array                                                                                  |

### Refreshing tokens

EVE access tokens are valid for about 20 minutes. Use the refresh token to get a new one:

```php
if ($token->hasExpired()) {
    $token = $sso->getAccessToken('refresh_token', [
        'refresh_token' => $token->getRefreshToken(),
    ]);
}
```

Save the new refresh token. EVE SSO can issue a different one each time.

### Calling ESI

The provider uses bearer authorization, so you can build authenticated ESI requests with it:

```php
$request = $sso->getAuthenticatedRequest(
    'GET',
    sprintf('https://esi.evetech.net/latest/characters/%d/killmails/recent/', $character->getId()),
    $token,
);

$killmails = $sso->getParsedResponse($request);
```

## Testing

```sh
composer install
composer test           # PHPStan, then Pest
composer test:coverage  # Pest with a coverage report
```

## License

This package is released under the MIT License. See [LICENSE](LICENSE).
