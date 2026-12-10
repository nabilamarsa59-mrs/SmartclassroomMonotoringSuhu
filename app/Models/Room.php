<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Room extends Model
{
    protected $fillable = ['name', 'floor', 'is_active', 'temp_max', 'humidity_max', 'device_token'];

    public function readings(): HasMany
    {
        return $this->hasMany(SensorReading::class);
    }

    public function latestReading(): HasOne
    {
        return $this->hasOne(SensorReading::class)->latestOfMany('recorded_at');
    }

    // 'normal' atau 'warning'
    public function getStatusAttribute(): string
    {
        $r = $this->latestReading;
        if (!$r) return 'normal';

        return ($r->temperature > $this->temp_max || $r->humidity > $this->humidity_max)
            ? 'warning' : 'normal';
    }
}