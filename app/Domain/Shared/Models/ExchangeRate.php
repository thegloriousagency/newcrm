<?php

namespace App\Domain\Shared\Models;

use App\Domain\Shared\Enums\Currency;
use Illuminate\Database\Eloquent\Model;

class ExchangeRate extends Model
{
    protected $fillable = [
        'base_currency',
        'quote_currency',
        'rate',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'base_currency' => Currency::class,
        'quote_currency' => Currency::class,
        'rate' => 'decimal:6',
    ];
}
