<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use BluPay\Laravel\BluPayServiceProvider;
use BluPay\Laravel\VerifyBluPayWebhook;
use BluPay\Sdk\Client;
use Illuminate\Config\Repository;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

$app = new Application(__DIR__);
$config = new Repository(['blupay' => [
    'api_key' => 'sandbox-fixture',
    'base_url' => 'http://127.0.0.1:9/api',
    'timeout_ms' => 100,
    'webhook_secret' => 'webhook-fixture',
]]);
$app->instance('config', $config);
$app->instance(\Illuminate\Contracts\Config\Repository::class, $config);
$app->register(BluPayServiceProvider::class);
check($app->make(Client::class) === $app->make(Client::class), 'Client is not shared');

$middleware = $app->make(VerifyBluPayWebhook::class);
$body = '{"event_id":"evt_fixture","event_type":"invoice.paid"}';
$ts = (string) ((int) floor(microtime(true) * 1000));
$signature = hash_hmac('sha256', $ts . $body, 'webhook-fixture');
$server = ['HTTP_X_BLUPAY_TIMESTAMP' => $ts, 'HTTP_X_BLUPAY_SIGNATURE' => $signature,
    'HTTP_X_BLUPAY_EVENT_ID' => 'evt_fixture'];
$next = static function (Request $request): Response {
    check($request->attributes->get('blupay.event')['event_id'] === 'evt_fixture', 'Missing event attribute');
    return new Response('OK');
};
$valid = Request::create('/api/blupay/webhook', 'POST', [], [], [], $server, $body);
check($middleware->handle($valid, $next)->getStatusCode() === 200, 'Valid webhook was rejected');
$invalid = Request::create('/api/blupay/webhook', 'POST', [], [], [], $server, $body . ' ');
check($middleware->handle($invalid, $next)->getStatusCode() === 401, 'Invalid webhook reached handler');
$config->set('blupay.webhook_secret', '');
check($middleware->handle($valid, $next)->getStatusCode() === 503, 'Missing credential did not fail closed');
echo "Laravel service-container and webhook middleware integration tests passed\n";
