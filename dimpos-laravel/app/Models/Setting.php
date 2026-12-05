<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'skey';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'skey',
        'svalue',
    ];
}
