<?php

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;

/**
 * An HTTP client that answers with the given responses in order and records each request.
 *
 * @param list<Response> $responses
 * @param ArrayObject<int,array<string,mixed>> $history
 */
function mockClient(array $responses, ArrayObject $history = new ArrayObject()): Client
{
    $stack = HandlerStack::create(new MockHandler($responses));
    $stack->push(Middleware::history($history));

    return new Client(["handler" => $stack]);
}

/** @param array<string,mixed> $body */
function json(array $body, int $status = 200): Response
{
    return new Response($status, ["content-type" => "application/json"], json_encode($body));
}
