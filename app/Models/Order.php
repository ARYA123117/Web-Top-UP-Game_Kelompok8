<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    public const PENDING = 'pending_payment';
    public const PAID = 'paid';
    public const PROCESSING = 'processing';
    public const SUCCESS = 'success';
    public const FAILED = 'failed';
    public const EXPIRED = 'expired';
    public const CANCELLED = 'cancelled';
    public const REFUNDED = 'refunded';

    /** status => [label, tone] */
    public const STATUSES = [
        self::PENDING => ['Menunggu Pembayaran', 'amber'],
        self::PAID => ['Dibayar, Menyiapkan Top Up', 'sky'],
        self::PROCESSING => ['Sedang Diproses', 'violet'],
        self::SUCCESS => ['Berhasil', 'emerald'],
        self::FAILED => ['Gagal', 'rose'],
        self::EXPIRED => ['Kedaluwarsa', 'slate'],
        self::CANCELLED => ['Dibatalkan', 'slate'],
        self::REFUNDED => ['Dana Dikembalikan', 'slate'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'cost_price' => 'integer',
            'total' => 'integer',
            'needs_refund' => 'boolean',
            'pay_data' => 'array',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'processing_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function tickets(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Ticket::class)->latest();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public static function generateInvoice(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $invoice = 'SC'.now()->format('ymd').$code;
        } while (static::query()->where('invoice_no', $invoice)->exists());

        return $invoice;
    }

    public function label(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function tone(): string
    {
        return self::STATUSES[$this->status][1] ?? 'slate';
    }

    public function isFinal(): bool
    {
        return in_array($this->status, [
            self::SUCCESS, self::FAILED, self::EXPIRED, self::CANCELLED, self::REFUNDED,
        ], true);
    }

    public function isPayable(): bool
    {
        return $this->status === self::PENDING
            && (config('suki.payment_ui') === 'custom' || filled($this->snap_token))
            && (! $this->expires_at || $this->expires_at->isFuture());
    }

    public function getProfitAttribute(): int
    {
        return $this->total - $this->cost_price;
    }

    /** ID akun disamarkan di halaman publik, mis. 12****89 */
    public function maskedAccount(): string
    {
        $id = (string) $this->account_id;
        $len = strlen($id);

        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return substr($id, 0, 2).str_repeat('*', max(1, $len - 4)).substr($id, -2);
    }
}
