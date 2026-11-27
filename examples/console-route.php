<?php

// Add this command to routes/console.php in your Laravel application.
use BluPay\Sdk\Client;
use Illuminate\Support\Facades\Artisan;

Artisan::command('blupay:invoice {amount} {currency} {order} {savedAttemptKey}', function (Client $client): void {
    $invoice = $client->createInvoice([
        'currencyAmount' => $this->argument('amount'),
        'currencySymbol' => $this->argument('currency'),
        'orderId' => $this->argument('order'),
    ], $this->argument('savedAttemptKey'));
    $this->line(json_encode(['link' => $invoice['link'], 'paymentUrl' => $invoice['paymentUrl']], JSON_THROW_ON_ERROR));
});
