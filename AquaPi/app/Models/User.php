<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'exploitation_id',
        'name',
        'first_name',
        'email',
        'password',
        'role',
        'status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function exploitation()
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function activites()
    {
        return $this->hasMany(Activite::class, 'utilisateur_id');
    }

    public function mouvementsStock()
    {
        return $this->hasMany(MouvementStock::class, 'utilisateur_id');
    }

    public function recoltes()
    {
        return $this->hasMany(Recolte::class, 'utilisateur_id');
    }

    public function operationsFinancieres()
    {
        return $this->hasMany(OperationFinanciere::class, 'utilisateur_id');
    }
}
