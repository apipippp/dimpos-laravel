<?php

namespace App\Models;

use App\Support\Format;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const TYPE_TAKEAWAY = 'takeaway';

    public const STATUS_BARU = 'baru';
    public const STATUS_DIPROSES = 'diproses';
    public const STATUS_SIAP = 'siap';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_BATAL = 'batal';

    protected $fillable = [
        'code',
        'queue_number',
        'order_type',
        'customer_name',
        'customer_phone',
        'pickup_time',
        'subtotal',
        'total',
        'payment_method',
        'paid_amount',
        'change_amount',
        'status',
        'note',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'queue_number' => 'integer',
            'pickup_time' => 'datetime',
            'subtotal' => 'integer',
            'total' => 'integer',
            'paid_amount' => 'integer',
            'change_amount' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function typeLabel(): string
    {
        return Format::typeLabel($this->order_type);
    }

    public function paymentLabel(): string
    {
        return Format::paymentLabel($this->payment_method ?? 'cash');
    }

    public function statusLabel(): string
    {
        return Format::statusLabel($this->status);
    }

    public function formattedQueue(): ?string
    {
        if (! $this->queue_number) {
            return null;
        }

        return '#' . str_pad((string) $this->queue_number, 3, '0', STR_PAD_LEFT);
    }
}
