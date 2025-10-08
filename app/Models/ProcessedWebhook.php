<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProcessedWebhook extends Model
{
    use HasFactory;

    protected $fillable = [
        'webhook_id', 'order_id', 'status', 'payload'
    ];

    protected $casts = [
        'payload' => 'array',
    ];
}
