<?php

namespace App\Webhooks\Verification;

use Illuminate\Http\Request;

/**
 * Checks that a webhook request was signed by the platform it claims to come from.
 * Each source has its own scheme; the VerifyWebhookSignature middleware picks one per route.
 */
interface WebhookSignatureVerifier
{
    /**
     * @throws InvalidWebhookSignature when the signature is missing, malformed, stale or does not match.
     */
    public function verify(Request $request): void;
}
