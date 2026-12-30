<?php

namespace App\Models;

use App\Modules\Catalog\Models\ProductReview;
use App\Modules\Catalog\Models\Wishlist;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Identity\Models\UserDevice;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Merchants\Models\MerchantMember;
use App\Modules\Orders\Models\Cart;
use App\Modules\Orders\Models\CustomerAddress;
use App\Modules\Orders\Models\Order;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'first_name',
        'last_name',
        'name',
        'email',
        'phone',
        'google_id',
        'avatar',
        'password',
        'password_hash',
        'locale',
        'status',
        'preferences',
        'email_verified_at',
        'phone_verified_at',
    ];

    protected $hidden = [
        'password_hash',
        'password',
        'remember_token',
        'totp_secret',
        'totp_recovery_codes',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (User $user): void {
            if (empty($user->public_id)) {
                $user->public_id = (string) Str::ulid();
            }
            if (empty($user->locale)) {
                $user->locale = 'ar';
            }
            if (empty($user->status)) {
                $user->status = 'active';
            }
        });
    }

    /**
     * Get the name of the password attribute for the user.
     */
    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    /**
     * Get the auth password for the user.
     */
    public function getAuthPassword(): ?string
    {
        return $this->password_hash;
    }

    /**
     * Provide a password attribute alias that writes to password_hash.
     */
    protected function password(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->password_hash,
            set: fn (?string $value): array => [
                'password_hash' => $value ? (Hash::needsRehash($value) ? Hash::make($value) : $value) : null,
            ],
        );
    }

    /**
     * Use public_id as the external route key.
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function merchantMemberships(): HasMany
    {
        return $this->hasMany(MerchantMember::class);
    }

    public function driver(): HasOne
    {
        return $this->hasOne(Driver::class);
    }

    public function activeMerchant(): ?Merchant
    {
        return $this->merchantMemberships()
            ->where('status', 'active')
            ->with([
                'merchant.stores.location',
                'merchant.stores.market',
                'merchant.onboarding',
                'merchant.documents',
                'merchant.categories',
            ])
            ->first()
            ?->merchant;
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class)->orderByDesc('is_default')->latest('id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function productReviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    public function getPreference(string $key, mixed $default = null): mixed
    {
        return data_get($this->preferences, $key, $default);
    }

    public function setPreference(string $key, mixed $value): void
    {
        $prefs = $this->preferences ?? [];
        data_set($prefs, $key, $value);
        $this->preferences = $prefs;
    }

    /**
     * Get the role-aware dashboard route name.
     */
    public function getDashboardRouteName(): string
    {
        if ($this->hasRole(['admin', 'super_admin'])) {
            return 'admin.dashboard';
        }

        if ($this->hasRole('merchant')) {
            return 'merchant.dashboard';
        }

        return 'customer.dashboard';
    }

    /**
     * Get the role-aware orders route name.
     */
    public function getOrdersRouteName(): string
    {
        if ($this->hasRole(['admin', 'super_admin'])) {
            return 'admin.orders.index';
        }

        if ($this->hasRole('merchant')) {
            return 'merchant.orders.index';
        }

        return 'customer.orders.index';
    }

    /**
     * Get the registered FCM devices for the user.
     */
    public function devices(): HasMany
    {
        return $this->hasMany(UserDevice::class);
    }

    /**
     * Route notifications for the FCM channel.
     *
     * @return array<int, string>
     */
    public function routeNotificationForFcm(): array
    {
        return $this->devices()
            ->pluck('token')
            ->filter()
            ->values()
            ->all();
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
            'phone_verified_at' => 'datetime',
            'password_hash' => 'hashed',
            'preferences' => 'array',
        ];
    }

    /**
     * Virtual full name backed by first_name and last_name columns.
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn (): string => trim(($this->first_name ?? '').' '.($this->last_name ?? '')),
            set: function (mixed $value): array {
                $parts = preg_split('/\s+/', trim((string) $value), 2) ?: [];

                return [
                    'first_name' => $parts[0] ?? '',
                    'last_name' => $parts[1] ?? '',
                ];
            },
        );
    }
}
