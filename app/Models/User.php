<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Default authenticatable user model for Laravel auth scaffolding.
 *
 * Why: retained for framework compatibility even though calculator APIs are session-based; this
 * keeps future authenticated features easy to introduce without structural rewrites.
 * Example: calculator endpoints work without login today, but this model supports adding
 * account-based history later without replacing the auth foundation.
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Define framework-managed attribute casts for persistence and serialization.
     *
     * Why: casting centralizes type behavior so verified timestamps are always DateTime objects
     * and incoming passwords are automatically hashed before write.
     * Example: assigning `$user->password = 'secret'` stores a hash, while
     * `$user->email_verified_at` is returned as a Carbon instance.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
