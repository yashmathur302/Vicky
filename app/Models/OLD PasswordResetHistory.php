<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PasswordResetHistory extends Model
{
    protected $table = 'password_reset_histories';

    protected $fillable = [
        'user_id',
        'token_hash',
        'ip_address',
        'status',
    ];

    protected $casts = [
        'ip_address' => 'encrypted', // auto encrypt and decrypt
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}