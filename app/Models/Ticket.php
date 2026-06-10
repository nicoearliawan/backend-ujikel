<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    protected $fillable = [
        'order_item_id',
        'ticket_code',
        'is_used',
    ];

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }
}
