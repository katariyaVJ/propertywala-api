<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProMembership;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RevenueCatWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $authHeader = (string) $request->header('Authorization', '');
        $expectedSecret = (string) config('services.revenuecat.webhook_secret', '');

        if ($expectedSecret === '') {
            Log::error('RevenueCat webhook secret is not configured.');
            return response()->json(['message' => 'Webhook not configured'], 500);
        }

        $providedToken = str_starts_with($authHeader, 'Bearer ')
            ? substr($authHeader, 7)
            : $authHeader;

        if (!hash_equals($expectedSecret, $providedToken)) {
            return response()->json(['message' => 'Unauthorized webhook'], 401);
        }

        $event = $request->input('event', []);
        $type = $event['type'] ?? '';
        $appUserId = $event['app_user_id'] ?? null;
        $productId = $event['product_id'] ?? 'Pro Plan';
        $price = (float) ($event['price_in_purchased_currency'] ?? $event['price'] ?? 0);
        $currency = $event['currency'] ?? 'INR';
        $store = $event['store'] ?? 'PLAY_STORE';
        $transactionId = $event['transaction_id'] ?? $event['original_transaction_id'] ?? null;
        $purchasedAtMs = $event['purchased_at_ms'] ?? null;
        $expirationAtMs = $event['expiration_at_ms'] ?? null;

        Log::info('RevenueCat Webhook Received', ['type' => $type, 'app_user_id' => $appUserId, 'product_id' => $productId]);

        $user = is_numeric($appUserId) ? User::find((int) $appUserId) : User::where('phone', $appUserId)->orWhere('email', $appUserId)->first();

        if (!$user) {
            return response()->json(['message' => 'User not found, acknowledged'], 200);
        }

        $validFrom = $purchasedAtMs ? Carbon::createFromTimestampMs($purchasedAtMs) : now();
        $validUntil = $expirationAtMs ? Carbon::createFromTimestampMs($expirationAtMs) : now()->addMonth();

        if (in_array($type, ['INITIAL_PURCHASE', 'RENEWAL', 'NON_RENEWING_PURCHASE', 'UNCANCELLATION'], true)) {
            // Idempotency: prevent duplicate revenue & membership rows on webhook retry
            if ($transactionId && ProMembership::where('transaction_id', $transactionId)->exists()) {
                return response()->json(['status' => 'duplicate_ignored']);
            }

            $productLower = strtolower((string) $productId);
            $contactLimit = str_contains($productLower, 'vip') ? 200 : (str_contains($productLower, 'starter') ? 3 : 40);

            ProMembership::create([
                'user_id' => $user->id,
                'plan_name' => $productId,
                'price_paid' => $price,
                'currency' => $currency,
                'store' => $store,
                'transaction_id' => $transactionId,
                'contact_limit' => $contactLimit,
                'contacts_used' => 0,
                'valid_from' => $validFrom,
                'valid_until' => $validUntil,
                'status' => 'Active',
            ]);
        } elseif (in_array($type, ['CANCELLATION', 'EXPIRATION'], true)) {
            $status = $type === 'CANCELLATION' ? 'Cancelled' : 'Expired';
            ProMembership::where('user_id', $user->id)
                ->where('status', 'Active')
                ->latest()
                ->first()
                ?->update(['status' => $status]);
        }

        return response()->json(['status' => 'ok']);
    }
}
