<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;

class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    use MustVerifyEmailTrait;
    use Prunable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'usertype_id',
        'password',
        'email_verified_at',
        'is_free',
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
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_free' => 'boolean',
        ];
    }

    /**
     * Get the user type that owns the user.
     */
    public function usertype(): BelongsTo
    {
        return $this->belongsTo(UserType::class);
    }

    /**
     * Get the posts for the user.
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * Check if the user can access the Filament admin panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'admin') {
            return $this->isAdmin() || $this->isSuperAdmin();
        }

        if ($panel->getId() === 'customer') {
            return $this->isCustomer() || $this->isAdmin() || $this->isSuperAdmin();
        }

        return true;
    }

    /**
     * Check if the user is a superadmin.
     */
    public function isSuperAdmin(): bool
    {
        return $this->usertype?->name === 'superadmin';
    }

    /**
     * Check if the user is an admin.
     */
    public function isAdmin(): bool
    {
        return $this->usertype?->name === 'admin';
    }

    /**
     * Check if the user is a customer.
     */
    public function isCustomer(): bool
    {
        return $this->usertype?->name === 'customer';
    }

    /**
     * Check if the user has a free account.
     */
    public function isFree(): bool
    {
        return (bool) $this->is_free;
    }

    /**
     * Determine if the model should be pruned.
     */
    public function prunable(): Builder
    {
        $pruneAfterDays = max(1, (int) Config::get('auth.unverified_email_prune_days', 30));

        return static::query()
            ->whereNull('email_verified_at', 'and', false)
            ->where('created_at', '<=', Carbon::now()->subDays($pruneAfterDays));
    }
}
