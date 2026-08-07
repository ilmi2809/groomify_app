<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'service_id',
        'capster_id',
        'status',
        'payment_method',
        'payment_status',
        'merchant_order_id',
        'payment_reference',
        'payment_url',
        'payment_channel_code',
        'subtotal',
        'fee',
        'total',
        'reserved_at',
        'ends_at',
        'paid_at',
        'gateway_payload',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'reserved_at' => 'datetime',
            'ends_at' => 'datetime',
            'paid_at' => 'datetime',
            'gateway_payload' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function capster(): BelongsTo
    {
        return $this->belongsTo(Capster::class, 'capster_id');
    }

    public function isConfirmedOrPaid(): bool
    {
        return ($this->payment_status === 'Lunas' || $this->status === 'Lunas' || $this->status === 'Terkonfirmasi')
            && $this->status !== 'Dibatalkan';
    }

    public function estimatedWaitTime(): ?string
    {
        if (! $this->isConfirmedOrPaid()) {
            return null;
        }

        $now = now();

        if ($now->gt($this->ends_at) || $this->status === 'Selesai') {
            return null;
        }

        if ($now->gte($this->reserved_at) && $now->lte($this->ends_at)) {
            return 'Waktu layanan tiba';
        }

        $diffSeconds = $now->diffInSeconds($this->reserved_at, false);
        if ($diffSeconds <= 0) {
            return 'Waktu layanan tiba';
        }

        $days = floor($diffSeconds / 86400);
        $hours = floor(($diffSeconds % 86400) / 3600);
        $minutes = floor(($diffSeconds % 3600) / 60);

        $parts = [];
        if ($days > 0) {
            $parts[] = "{$days} Hari";
        }
        if ($hours > 0) {
            $parts[] = "{$hours} Jam";
        }
        if ($minutes > 0 || empty($parts)) {
            $parts[] = "{$minutes} Menit";
        }

        return implode(' ', $parts);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }
}
