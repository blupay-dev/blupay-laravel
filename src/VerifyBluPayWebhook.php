<?php

declare(strict_types=1);

namespace BluPay\Laravel;

use BluPay\Sdk\ApiException;
use BluPay\Sdk\Webhook;
use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class VerifyBluPayWebhook
{
    public function __construct(private readonly Repository $config)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $secret = $this->config->get('blupay.webhook_secret');
        if (!is_string($secret) || $secret === '') {
            return new JsonResponse(['message' => 'BluPay webhook verification unavailable'], 503);
        }
        try {
            $event = Webhook::verify(
                $request->getContent(),
                (string) $request->header('X-BluPay-Timestamp'),
                (string) $request->header('X-BluPay-Signature'),
                (string) $request->header('X-BluPay-Event-Id'),
                $secret,
            );
        } catch (ApiException) {
            return new JsonResponse(['message' => 'Invalid BluPay webhook'], 401);
        }
        $request->attributes->set('blupay.event', $event);
        return $next($request);
    }
}
