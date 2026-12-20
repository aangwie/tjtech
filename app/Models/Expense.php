<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    // Casting agar tanggal otomatis jadi objek Carbon
    protected $casts = [
        'transaction_date' => 'date',
    ];
}
