<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    public const OPEN = 'open';
    public const REPLIED = 'replied';
    public const RESOLVED = 'resolved';

    public const CATEGORIES = [
        'item_not_received' => 'Item belum masuk',
        'wrong_account' => 'Salah akun / ID',
        'refund' => 'Minta refund',
        'other' => 'Lainnya',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['replied_at' => 'datetime', 'resolved_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }

    public function statusLabel(): string
    {
        return ['open' => 'Menunggu balasan', 'replied' => 'Sudah dibalas', 'resolved' => 'Selesai'][$this->status] ?? $this->status;
    }
}
