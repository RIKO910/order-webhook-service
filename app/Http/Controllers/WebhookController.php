<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessOrderJob;
use App\Services\IdempotencyService;
use App\Services\WebhookAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WebhookController extends Controller
{
    public function handleOrder(Request $request): JsonResponse
    {
        $authService = app(WebhookAuthService::class);
        $idempotencyService = app(IdempotencyService::class);

        $payload = $request->all();
        $signature = $request->header('X-Webhook-Signature');
        $webhookId = $request->header('X-Webhook-ID', Str::uuid()->toString());

        // Validate payload
        $validation = $this->validateOrderPayload($payload);
        if (!$validation['valid']) {
            Log::warning('Invalid webhook payload', [
                'webhook_id' => $webhookId,
                'errors' => $validation['errors']
            ]);
            return response()->json(['error' => 'Invalid payload', 'details' => $validation['errors']], 422);
        }

        $orderId = $payload['order_id'];

        // Check for duplicates
        if ($idempotencyService->isDuplicate($webhookId, $orderId)) {
            Log::info('Duplicate webhook detected', ['webhook_id' => $webhookId, 'order_id' => $orderId]);
            $idempotencyService->markAsDuplicate($webhookId);
            return response()->json(['status' => 'ignored', 'reason' => 'duplicate'], 200);
        }

        // Process order in background
        $idempotencyService->markAsProcessing($webhookId, $orderId, $payload);
        ProcessOrderJob::dispatch($webhookId, $payload);

        Log::info('Webhook accepted and queued for processing', [
            'webhook_id' => $webhookId, 'order_id' => $orderId
        ]);

        return response()->json(['status' => 'accepted'], 202);
    }

    public function show(string $orderId): JsonResponse
    {
        $order = \App\Models\Order::with('items')
            ->where('order_id', $orderId)
            ->first();

        if (!$order) {
            return response()->json(['error' => 'Order not found'], 404);
        }

        return response()->json([
            'order' => $order,
            'items' => $order->items
        ]);
    }

    public function status(): JsonResponse
    {
        $stats = \App\Models\ProcessedWebhook::selectRaw('
            COUNT(*) as total_webhooks,
            SUM(CASE WHEN status = "processed" THEN 1 ELSE 0 END) as processed_orders,
            SUM(CASE WHEN status = "duplicate" THEN 1 ELSE 0 END) as duplicate_webhooks,
            SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) as failed_webhooks
        ')->first();

        return response()->json([
            'total_webhooks_received' => (int) ($stats->total_webhooks ?? 0),
            'orders_successfully_stored' => (int) ($stats->processed_orders ?? 0),
            'duplicate_webhooks_ignored' => (int) ($stats->duplicate_webhooks ?? 0),
            'failed_webhooks' => (int) ($stats->failed_webhooks ?? 0),
            'success_rate' => ($stats->total_webhooks ?? 0) > 0
                ? round((($stats->processed_orders ?? 0) / ($stats->total_webhooks ?? 1)) * 100, 2)
                : 0
        ]);
    }

    private function validateOrderPayload(array $payload): array
    {
        $errors = [];

        if (empty($payload['order_id'])) {
            $errors[] = 'order_id is required';
        }

        if (empty($payload['customer_email'])) {
            $errors[] = 'customer_email is required';
        } elseif (!filter_var($payload['customer_email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'customer_email must be a valid email';
        }

        if (!isset($payload['total_amount']) || $payload['total_amount'] <= 0) {
            $errors[] = 'total_amount must be a positive number';
        }

        if (empty($payload['items']) || !is_array($payload['items'])) {
            $errors[] = 'items must be a non-empty array';
        } else {
            foreach ($payload['items'] as $index => $item) {
                if (empty($item['product_id'])) {
                    $errors[] = "items[{$index}].product_id is required";
                }
                if (empty($item['product_name'])) {
                    $errors[] = "items[{$index}].product_name is required";
                }
                if (!isset($item['quantity']) || $item['quantity'] <= 0) {
                    $errors[] = "items[{$index}].quantity must be a positive integer";
                }
                if (!isset($item['unit_price']) || $item['unit_price'] <= 0) {
                    $errors[] = "items[{$index}].unit_price must be a positive number";
                }
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
}
