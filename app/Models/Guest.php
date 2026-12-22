<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Guest extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'registered' => 'boolean', 'gift_given' => 'boolean',
        'lunch_given' => 'boolean', 'walk_in' => 'boolean',
    ];
}
