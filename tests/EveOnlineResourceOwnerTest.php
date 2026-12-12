<?php

use Killmails\OAuth2\Client\Provider\EveOnlineResourceOwner;

it("parses the character ID from the subject", function (string $sub, int $id): void {
    expect((new EveOnlineResourceOwner(["sub" => $sub]))->getId())->toBe($id);
})->with([
    "character" => ["CHARACTER:EVE:2112625428", 2112625428],
    "not a number" => ["CHARACTER:EVE:abc", 0],
    "missing" => ["", 0],
]);

it("returns the scopes as a list of strings", function (mixed $scp, array $scopes): void {
    expect((new EveOnlineResourceOwner(["scp" => $scp]))->getScopes())->toBe($scopes);
})->with([
    "several" => [["publicData", "esi-mail.read_mail.v1"], ["publicData", "esi-mail.read_mail.v1"]],
    "one, as a string" => ["publicData", ["publicData"]],
    "with non-strings" => [["publicData", 42, null], ["publicData"]],
]);

it("returns empty values when claims are missing", function (): void {
    $owner = new EveOnlineResourceOwner();

    expect($owner->getId())->toBe(0)
        ->and($owner->getName())->toBe("")
        ->and($owner->getOwner())->toBe("")
        ->and($owner->getScopes())->toBe([]);
});
