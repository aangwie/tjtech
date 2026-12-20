<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'admin_id',
        'nama',
        'kategori',
        'customer_id',
        'ip_address',
        'keterangan',
        'rasio',
        'redaman',
        'latitude',
        'longitude',
        'foto',
        'out_details',
    ];

    protected $casts = [
        'out_details' => 'array',
    ];

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function sourceRelations()
    {
        return $this->hasMany(DeviceRelation::class, 'source_id');
    }

    public function targetRelations()
    {
        return $this->hasMany(DeviceRelation::class, 'target_id');
    }
}
