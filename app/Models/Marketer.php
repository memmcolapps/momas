<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Marketer extends Model
{
    use HasFactory;

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'no_of_estate',
    ];

    protected $casts = [
        'no_of_estate' => 'integer',
    ];

    public function estates()
    {
        return $this->hasMany(Estate::class);
    }
}
