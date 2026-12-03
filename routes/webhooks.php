<?php

use App\Enums\WebhookSource;
use App\Http\Controllers\Webhooks\RechargeWebhookController;
use App\Http\Controllers\Webhooks\ShopifyWebhookController;
use App\Http\Middleware\LogWebhookRequest;
use App\Http\Middleware\RequireHttpsForWebhooks;
use App\Http\Middleware\VerifyWebhookSignature;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Webhook Routes
|--------------------------------------------------------------------------
|
| Registered outside the "web" group: no sessions, cookies or CSRF. Every
| request is authenticated by its HMAC signature instead.
|
| Order matters: log first (so rejections are logged too), then HTTPS, then
| resolve the Recharge {shop} (its secret signs the body), then verify the
| signature. The controller only runs for a correctly signed request.
|
*/

Route::prefix('webhooks')
    ->middleware([LogWebhookRequest::class, RequireHttpsForWebhooks::class, SubstituteBindings::class])
    ->name('webhooks.')
    ->group(function (): void {
        Route::post('shopify', ShopifyWebhookController::class)
            ->middleware(VerifyWebhookSignature::for(WebhookSource::Shopify))
            ->name('shopify');

        Route::post('recharge/{shop:uuid}/{topic}', RechargeWebhookController::class)
            ->middleware(VerifyWebhookSignature::for(WebhookSource::Recharge))
            ->whereUuid('shop')
            ->where('topic', '[a-z_]+/[a-z_]+')
            ->name('recharge');
    });
