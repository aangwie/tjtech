<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class WhatsappSetting extends Model
{
    use BelongsToTenant;

    protected $guarded = [];
}
