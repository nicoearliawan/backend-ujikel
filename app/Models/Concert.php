<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Concert extends Model
{
    protected $fillable = [
        'title',
        'artist',
        'venue',
        'concert_date',
        'concert_time',
        'description',
        'poster',
    ];

    protected $appends = [
        'poster_url'
    ];

    public function getPosterUrlAttribute()
    {
        if (!$this->poster) {
            return null;
        }

        if (filter_var($this->poster, FILTER_VALIDATE_URL)) {
            return $this->poster;
        }

        return asset('storage/' . $this->poster);
    }

    public function ticketTypes()
    {
        return $this->hasMany(TicketType::class);
    }
}
