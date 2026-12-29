<?php

declare(strict_types=1);

use Tests\Support\Architecture\HttpTimeoutGuard;
use Tests\Support\Architecture\PhpFileInspector;
use Tests\Support\SourceSandbox;

uses()->group('arch');

$head = "<?php\nnamespace App;\nuse Illuminate\\Support\\Facades\\Http;\nuse Illuminate\\Http\\Client\\Factory;\nuse Illuminate\\Http\\Client\\PendingRequest;\nuse Illuminate\\Http\\Client\\Pool;\n";
$guard = static fn (): HttpTimeoutGuard => new HttpTimeoutGuard(new PhpFileInspector(), dirname(__DIR__, 2), 'app');

dataset('outbound clients that may hang', [
    'a plain call' => ["Http::get('https://example.com');\n"],
    'only a timeout' => ["Http::timeout(5)->get('https://example.com');\n"],
    'only a connect timeout' => ["Http::connectTimeout(2)->get('https://example.com');\n"],
    'a timeout of zero' => ["Http::connectTimeout(2)->timeout(0)->get('https://example.com');\n"],
    'a timeout of zero as a float' => ["Http::connectTimeout(2)->timeout(0.0)->get('/');\n"],
    'a connect timeout of null' => ["Http::connectTimeout(null)->timeout(5)->get('/');\n"],
    'a negative timeout' => ["Http::connectTimeout(2)->timeout(-1)->get('/');\n"],
    'a timeout of false' => ["Http::connectTimeout(2)->timeout(false)->get('/');\n"],
    'a later timeout that removes the limit' => ["Http::connectTimeout(2)->timeout(5)->withToken('x')->timeout(0)->get('/');\n"],
    'a later connect timeout that removes the limit' => ["Http::connectTimeout(2)->timeout(5)->connectTimeout(0.0)->get('/');\n"],
    'later options that remove the limit' => ["Http::connectTimeout(2)->timeout(5)->withOptions(['timeout' => 0])->get('/');\n"],
    'later options that remove the connect limit' => ["Http::connectTimeout(2)->timeout(5)->withOptions(['connect_timeout' => null])->get('/');\n"],
    'a macro whose last timeout removes the limit' => ["Http::macro('github', fn () => \$this->baseUrl('x')->connectTimeout(2)->timeout(5)->timeout(0));\n"],
    'a guzzle client with a timeout of zero as a float' => ["new \\GuzzleHttp\\Client(['timeout' => 0.0, 'connect_timeout' => 1]);\n"],
    'a kept client whose limit is removed later' => ["\$client = Http::timeout(5)->connectTimeout(1);\n\$client->timeout(0)->get('/');\n"],
    'a kept client changed in a statement of its own' => ["\$client = Http::timeout(5)->connectTimeout(1);\n\$client->timeout(0);\n\$client->get('/');\n"],
    'a client kept from a kept client' => ["\$client = Http::timeout(5)->connectTimeout(1);\n\$other = \$client->withToken('x');\n\$other->connectTimeout(null);\n"],
    'a kept client whose options are changed' => ["\$client = Http::timeout(5)->connectTimeout(1);\n\$client->withOptions(['timeout' => 0]);\n"],
    'a client in a property' => ["final class A { private \$client; public function a(): void { \$this->client = Http::timeout(5)->connectTimeout(1); } public function b(): void { \$this->client->timeout(0); } }\n"],
    'a client from a method of the class' => ["final class A { private function client(): PendingRequest { return Http::timeout(5)->connectTimeout(1); } public function a(): void { \$this->client()->timeout(0)->get('/'); } }\n"],
    'a new request object kept' => ["\$client = new PendingRequest();\n\$client->timeout(0);\n"],
    'a client kept for later' => ["\$client = Http::baseUrl('https://example.com');\n"],
    'the global alias' => ["\\Http::post('https://example.com');\n"],
    'a macro that sets one' => ["Http::macro('github', fn () => Http::baseUrl('x')->timeout(5)->connectTimeout(1));\nHttp::macro('gitlab', fn () => \$this->baseUrl('x'));\n"],
    'an injected factory' => ["final class A { public function __construct(private Factory \$http) {} public function a(): void { \$this->http->withToken('x')->get('/'); } }\n"],
    'a typed request' => ["function a(PendingRequest \$request): void { \$request->post('/'); }\n"],
    'a new request object' => ["(new PendingRequest())->timeout(3)->get('/');\n"],
    'a pooled request' => ["Http::pool(fn (Pool \$pool) => [\$pool->get('/')]);\n"],
    'a guzzle client without a connect timeout' => ["new \\GuzzleHttp\\Client(['timeout' => 3]);\n"],
    'a guzzle client without options' => ["new \\GuzzleHttp\\Client();\n"],
]);

it('detects an outbound client without both timeouts', function (string $source) use ($guard, $head): void {
    $violations = $guard()->inSource($head . $source);

    expect($violations)->toHaveCount(1)
        ->and($violations[0])->toContain('without both connectTimeout() and timeout()');
})->with('outbound clients that may hang');

dataset('outbound clients with both timeouts and near misses', [
    'both' => ["Http::connectTimeout(2)->timeout(5)->get('/');\n"],
    'in the other order' => ["Http::withToken('x')->timeout(5)->connectTimeout(2)->post('/');\n"],
    'a number from a variable' => ["function a(int \$seconds): void { Http::timeout(\$seconds)->connectTimeout(\$seconds)->get('/'); }\n"],
    'a float of half a second' => ["Http::connectTimeout(0.5)->timeout(2.5)->get('/');\n"],
    'a later timeout that sets a limit after none' => ["Http::timeout(0)->connectTimeout(2)->timeout(5)->get('/');\n"],
    'later options without a timeout' => ["Http::connectTimeout(2)->timeout(5)->withOptions(['verify' => true])->get('/');\n"],
    'limits set by options' => ["Http::withOptions(['timeout' => 5, 'connect_timeout' => 2])->get('/');\n"],
    'a kept client with another limit' => ["\$client = Http::timeout(5)->connectTimeout(1);\n\$client->timeout(30)->get('/');\n"],
    'a kept client with a limit from a variable' => ["function a(int \$s): void { \$client = Http::timeout(5)->connectTimeout(1);\n\$client->timeout(\$s); }\n"],
    'the timeout of something that is no client' => ["function a(\$job, \$lock): void { \$job->timeout(0); \$lock->withOptions(['timeout' => 0]); }\n"],
    'a macro and its use' => ["Http::macro('github', fn () => \$this->baseUrl('x')->connectTimeout(2)->timeout(5));\nHttp::github()->get('/');\n"],
    'fakes and assertions' => ["Http::fake();\nHttp::preventStrayRequests();\nHttp::assertSent(fn () => true);\nHttp::response([], 200);\n"],
    'a pooled request with both' => ["Http::pool(fn (Pool \$pool) => [\$pool->connectTimeout(1)->timeout(2)->get('/')]);\n"],
    'configuration of a typed request without sending' => ["function a(PendingRequest \$request): void { \$request->retry(2); }\n"],
    'a get of something else' => ["\$collection->get('a');\n"],
    'a guzzle client with both' => ["new \\GuzzleHttp\\Client(['timeout' => 3, 'connect_timeout' => 1]);\n"],
]);

it('accepts a client that states both, and the near misses', function (string $source) use ($guard, $head): void {
    expect($guard()->inSource($head . $source))->toBe([]);
})->with('outbound clients with both timeouts and near misses');

it('reads a tree under a dot directory and names the file relative to the root', function () use ($head): void {
    $root = SourceSandbox::create(['app/Client.php' => $head . "Http::get('/');\n"], prefix: '.checkout-');

    try {
        $violations = new HttpTimeoutGuard(new PhpFileInspector(), $root, 'app')->violations();
    } finally {
        SourceSandbox::remove($root);
    }

    expect($violations)->toHaveCount(1)
        ->and($violations[0])->toStartWith('app/Client.php:7: a request');
});

it('states both timeouts on every outbound client of the application', function (): void {
    expect(new HttpTimeoutGuard(new PhpFileInspector(), dirname(__DIR__, 2), 'app')->violations())->toBe([]);
});
