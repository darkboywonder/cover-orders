<?php

namespace App\Http\Middleware;

use App\Enums\WebhookSource;
use App\Webhooks\Verification\InvalidWebhookSignature;
use App\Webhooks\Verification\RechargeSignatureVerifier;
use App\Webhooks\Verification\ShopifySignatureVerifier;
use App\Webhooks\Verification\WebhookSignatureVerifier;
use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects a webhook with 401 unless its HMAC signature is valid for the route's source.
 * Runs before the controller, so an unsigned request is never parsed, stored or queued.
 *
 * Apply it per route with VerifyWebhookSignature::for(WebhookSource::Shopify).
 */
class VerifyWebhookSignature
{
    public function __construct(private readonly Container $container) {}

    public static function for(WebhookSource $source): string
    {
        return static::class.':'.$source->value;
    }

    public function handle(Request $request, Closure $next, string $source): Response
    {
        $webhookSource = WebhookSource::from($source);

        LogWebhookRequest::addContext($request, ['source' => $webhookSource->value]);

        try {
            $this->verifierFor($webhookSource)->verify($request);
        } catch (InvalidWebhookSignature $exception) {
            LogWebhookRequest::addContext($request, ['outcome' => 'rejected', 'reason' => $exception->getMessage()]);

            abort(401, 'Invalid signature.');
        }

        return $next($request);
    }

    private function verifierFor(WebhookSource $source): WebhookSignatureVerifier
    {
        return $this->container->make(match ($source) {
            WebhookSource::Shopify => ShopifySignatureVerifier::class,
            WebhookSource::Recharge => RechargeSignatureVerifier::class,
        });
    }
}
