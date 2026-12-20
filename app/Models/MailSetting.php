<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class MailSetting extends Model
{
    use BelongsToTenant;

    protected $guarded = [];
}
