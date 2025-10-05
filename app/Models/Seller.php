<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Seller extends Model
{
    protected $fillable = [
        'name',
        'email',
        'mercadopago_user_id',
        'mercadopago_access_token',
        'mercadopago_refresh_token',
        'token_expires_at',
        'commission_percentage',
    ];

    protected $casts = [
        'token_expires_at' => 'datetime',
        'commission_percentage' => 'decimal:2',
    ];

    public function isConnectedToMercadopago(): bool
    {
        return !is_null($this->mercadopago_access_token);
    }
}
