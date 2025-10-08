<?php
namespace App\Services;
use App\Models\ProcessedWebhook;

class IdempotencyService
{
    public function isDuplicate(string $webhookId, string $orderId): bool
    {
        return ProcessedWebhook::where('webhook_id', $webhookId)
            ->orWhere('order_id', $orderId)
            ->where('status', 'processed')
            ->exists();
    }

    public function markAsProcessing(string $webhookId, string $orderId, array $payload): void
    {
        ProcessedWebhook::create([
            'webhook_id' => $webhookId, 'order_id' => $orderId,
            'status' => 'processing', 'payload' => $payload,
        ]);
    }

    public function markAsProcessed(string $webhookId): void
    {
        ProcessedWebhook::where('webhook_id', $webhookId)->update(['status' => 'processed']);
    }

    public function markAsDuplicate(string $webhookId): void
    {
        ProcessedWebhook::where('webhook_id', $webhookId)->update(['status' => 'duplicate']);
    }

    public function markAsFailed(string $webhookId): void
    {
        ProcessedWebhook::where('webhook_id', $webhookId)->update(['status' => 'failed']);
    }
}
