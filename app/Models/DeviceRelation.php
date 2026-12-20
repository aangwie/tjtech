<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class DeviceRelation extends Model
{
    use BelongsToTenant;

    protected $fillable = ['admin_id', 'source_id', 'target_id'];

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function source()
    {
        return $this->belongsTo(Device::class, 'source_id');
    }

    public function target()
    {
        return $this->belongsTo(Device::class, 'target_id');
    }
}
