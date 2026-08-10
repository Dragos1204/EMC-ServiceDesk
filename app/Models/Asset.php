<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Asset extends Model
{
    use HasFactory;

    protected $table = 'assets';

    public $timestamps = false;

    protected $fillable = [
        'hostname',
        'ip_address',
        'mac_address',
        'api_token',
        'status',
    ];
}
