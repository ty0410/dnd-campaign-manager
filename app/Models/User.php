<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'username', 'email', 'password', 'bio', 'play_style', 'favorite_class', 'show_characters'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_USER = 'user';
    public const ROLE_ADMIN = 'admin';

    /** Días que deben pasar entre dos cambios del nombre de usuario público. */
    public const USERNAME_COOLDOWN_DAYS = 30;

    public const PLAY_STYLES = ['narrativo', 'combate', 'exploracion', 'interpretacion', 'estrategia'];
    public const CLASSES = ['barbarian', 'bard', 'cleric', 'druid', 'fighter', 'monk', 'paladin', 'ranger', 'rogue', 'sorcerer', 'warlock', 'wizard'];

    /** Fecha a partir de la cual se puede volver a cambiar el nombre de usuario (null si ya se puede). */
    public function usernameNextChangeAt(): ?\Illuminate\Support\Carbon
    {
        if (! $this->username_changed_at) {
            return null;
        }

        $next = $this->username_changed_at->copy()->addDays(self::USERNAME_COOLDOWN_DAYS);

        return $next->isFuture() ? $next : null;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Nombre de usuario libre derivado de un texto (nombre, parte local del correo...).
     */
    public static function makeUsername(string $base): string
    {
        $slug = \Illuminate\Support\Str::of(\Illuminate\Support\Str::ascii($base))
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '_')
            ->trim('_')
            ->limit(22, '')
            ->toString() ?: 'usuario';

        $candidate = $slug;
        $n = 1;

        while (static::where('username', $candidate)->exists()) {
            $candidate = $slug . '_' . (++$n);
        }

        return $candidate;
    }

    public function isDeactivated(): bool
    {
        return $this->deactivated_at !== null;
    }

    /**
     * URL pública de la foto de perfil (null si no tiene).
     */
    protected function avatarUrl(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::get(
            fn () => $this->avatar_path
                ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->avatar_path)
                : null
        );
    }

    protected $appends = ['avatar_url'];

    /**
     * Campañas donde el usuario es Dungeon Master.
     */
    public function masteredCampaigns(): HasMany
    {
        return $this->hasMany(Campaign::class, 'master_id');
    }

    /**
     * Campañas en las que participa el usuario.
     */
    public function campaigns(): BelongsToMany
    {
        return $this->belongsToMany(Campaign::class)
            ->withTimestamps();
    }

    /**
     * Personajes controlados por el usuario.
     */
    public function characters(): HasMany
    {
        return $this->hasMany(Character::class);
    }

    /**
     * Notas creadas por el usuario.
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'username_changed_at' => 'datetime',
            'show_characters' => 'boolean',
            'password' => 'hashed',
        ];
    }
}