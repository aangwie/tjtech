<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class RouterSetting extends Model
{
    use BelongsToTenant;

    // Sesuaikan dengan nama tabel asli kamu
    protected $table = 'router_settings';

    protected $guarded = ['id'];
}
