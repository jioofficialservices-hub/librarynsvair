<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Env;
use RuntimeException;

final class StripeService
{
    public function createCheckoutSession(int $bookId): string
    {
        $secret = Env::get('STRIPE_SECRET_KEY', '');
        if ($secret === '') {
            throw new RuntimeException('Stripe key not configured.');
        }

        $payload = http_build_query([
            'mode' => 'payment',
            'line_items[0][price]' => Env::get('STRIPE_PRICE_ID', ''),
            'line_items[0][quantity]' => 1,
            'success_url' => Env::get('STRIPE_SUCCESS_URL', '') . '&book=' . $bookId,
            'cancel_url' => Env::get('STRIPE_CANCEL_URL', '') . '&book=' . $bookId,
            'metadata[book_id]' => (string) $bookId,
        ]);

        $ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $secret,
                'Content-Type: application/x-www-form-urlencoded',
            ],
        ]);

        $response = curl_exec($ch);
        if ($response === false) {
            throw new RuntimeException('Stripe request failed.');
        }

        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $json = json_decode($response, true);
        if ($code >= 400 || !isset($json['url'])) {
            throw new RuntimeException('Unable to create Stripe checkout session.');
        }

        return $json['url'];
    }
}
