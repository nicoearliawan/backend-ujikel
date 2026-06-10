<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketType extends Model
{
    protected $fillable = [
        'concert_id',
        'name',
        'price',
        'quota',
        'sold',
    ];

    public function concert()
    {
        return $this->belongsTo(Concert::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
