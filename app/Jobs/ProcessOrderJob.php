<?php
namespace App\Jobs;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\IdempotencyService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $webhookId,
        public array $orderData
    ) {}

    public function handle(IdempotencyService $idempotencyService): void
    {
        try {
            DB::transaction(function () use ($idempotencyService) {
                // Create order
                $order = Order::create([
                    'order_id' => $this->orderData['order_id'],
                    'customer_email' => $this->orderData['customer_email'],
                    'total_amount' => $this->orderData['total_amount'],
                    'currency' => $this->orderData['currency'] ?? 'USD',
                    'status' => $this->orderData['status'] ?? 'pending',
                    'shipping_address' => $this->orderData['shipping_address'] ?? [],
                    'order_date' => $this->orderData['order_date'] ?? now(),
                ]);

                // Create order items
                foreach ($this->orderData['items'] as $item) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $item['product_id'],
                        'product_name' => $item['product_name'],
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'total_price' => $item['quantity'] * $item['unit_price'],
                    ]);
                }

                // Mark as processed
                $idempotencyService->markAsProcessed($this->webhookId);

                Log::info("Order processed successfully", [
                    'webhook_id' => $this->webhookId,
                    'order_id' => $this->orderData['order_id']
                ]);
            });
        } catch (\Exception $e) {
            $idempotencyService->markAsFailed($this->webhookId);
            Log::error("Failed to process order", [
                'webhook_id' => $this->webhookId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}
