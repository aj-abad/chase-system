<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $guarded = [];

    /** Memoized resolved permission keys (see abilities()). */
    protected ?array $resolvedAbilities = null;

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'legacy_password',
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
            'permissions' => 'array',
            'rate' => 'decimal:2',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function permissionOverrides(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class)->withPivot('granted');
    }

    /** SYSTEM / ADMINISTRATOR bypass every permission check. */
    public function isSuperadmin(): bool
    {
        return (bool) $this->role?->is_superadmin;
    }

    /**
     * Resolved permission keys: role grants ∪ per-user grants − per-user denies.
     * Superadmin resolves to every declared permission key.
     *
     * @return array<int, string>
     */
    public function abilities(): array
    {
        if ($this->resolvedAbilities !== null) {
            return $this->resolvedAbilities;
        }

        if ($this->isSuperadmin()) {
            return $this->resolvedAbilities = Permission::query()->pluck('key')->all();
        }

        $keys = $this->role ? $this->role->permissions()->pluck('key')->all() : [];
        $grants = [];
        $denies = [];
        foreach ($this->permissionOverrides as $permission) {
            if ($permission->pivot->granted) {
                $grants[] = $permission->key;
            } else {
                $denies[] = $permission->key;
            }
        }

        return $this->resolvedAbilities = array_values(
            array_diff(array_unique([...$keys, ...$grants]), $denies)
        );
    }

    public function hasPermission(string $key): bool
    {
        return $this->isSuperadmin() || in_array($key, $this->abilities(), true);
    }
}
