<?php

namespace Tests\Feature\Http\Middleware;

use App\Enums\WebhookSource;
use App\Http\Middleware\VerifyWebhookSignature;
use App\Webhooks\Verification\ShopifySignatureVerifier;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class VerifyWebhookSignatureTest extends TestCase
{
    private const SHOPIFY_SECRET = 'middleware-test-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.shopify.webhook_secret' => self::SHOPIFY_SECRET]);

        Route::post('verify-test/shopify', fn (): string => 'handled')
            ->middleware(VerifyWebhookSignature::for(WebhookSource::Shopify));

        Route::post('verify-test/recharge', fn (): string => 'handled')
            ->middleware(VerifyWebhookSignature::for(WebhookSource::Recharge));
    }

    public function test_passes_a_correctly_signed_request_to_the_handler(): void
    {
        $body = '{"id":1}';

        $response = $this->call('POST', 'verify-test/shopify', server: [
            'HTTP_X_SHOPIFY_HMAC_SHA256' => ShopifySignatureVerifier::sign($body, self::SHOPIFY_SECRET),
        ], content: $body);

        $response->assertOk()->assertSeeText('handled');
    }

    public function test_rejects_a_bad_signature_before_the_handler_runs(): void
    {
        $response = $this->call('POST', 'verify-test/shopify', server: [
            'HTTP_X_SHOPIFY_HMAC_SHA256' => ShopifySignatureVerifier::sign('a different body', self::SHOPIFY_SECRET),
        ], content: '{"id":1}');

        $response->assertUnauthorized()->assertDontSeeText('handled');
    }

    public function test_rejects_a_recharge_route_that_does_not_resolve_a_shop(): void
    {
        $response = $this->call('POST', 'verify-test/recharge', content: '{"subscription":{"id":1}}');

        $response->assertUnauthorized()->assertDontSeeText('handled');
    }
}
