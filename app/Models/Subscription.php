<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property int $id
 * @property int $user_id
 * @property string $plan_id
 * @property string $plan_name
 * @property int $storage_gb
 * @property string $billing_cycle
 * @property float $price
 * @property \Illuminate\Support\Carbon|null $starts_at
 * @property \Illuminate\Support\Carbon|null $expires_at
 * @property bool $is_active
 * @property string $payment_status
 * @property string|null $notes
 * @property-read User $user
 */
class Subscription extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_subscriptions';

    protected $fillable = [
        'user_id',
        'plan_id',
        'plan_name',
        'storage_gb',
        'billing_cycle',
        'price',
        'starts_at',
        'expires_at',
        'is_active',
        'payment_status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
            'price' => 'decimal:2',
        ];
    }

    /**
     * Get the user that owns the subscription.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if subscription is expired
     */
    public function isExpired(): bool
    {
        if (!$this->expires_at) {
            return false; // No expiration date means it's permanent
        }
        return $this->expires_at->isPast();
    }

    /**
     * Check if subscription is valid (active and not expired)
     */
    public function isValid(): bool
    {
        return $this->is_active && !$this->isExpired() && $this->payment_status === 'paid';
    }

    /**
     * Get storage limit in bytes
     */
    public function getStorageLimitBytes(): int
    {
        return $this->storage_gb * 1024 * 1024 * 1024;
    }

    /**
     * Get all payments for this subscription
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'subscription_id');
    }

    /**
     * Scope: Get active subscriptions
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope: Get expired subscriptions
     */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->where('expires_at', '<', now());
    }

    /**
     * Scope: Get valid subscriptions (active, paid, not expired)
     */
    public function scopeValid(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('payment_status', 'paid')
            ->where(function ($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            });
    }

    /**
     * Scope: Get subscriptions by plan
     */
    public function scopeByPlan(Builder $query, string $planId): Builder
    {
        return $query->where('plan_id', $planId);
    }

    /**
     * Scope: Get subscriptions by billing cycle
     */
    public function scopeByBillingCycle(Builder $query, string $billingCycle): Builder
    {
        return $query->where('billing_cycle', $billingCycle);
    }

    /**
     * Scope: Get subscriptions by user
     */
    public function scopeByUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope: Get subscriptions expiring soon
     */
    public function scopeExpiringSoon(Builder $query, int $days = 7): Builder
    {
        return $query->where('is_active', true)
            ->where('expires_at', '>=', now())
            ->where('expires_at', '<=', now()->addDays($days));
    }

    /**
     * Get formatted price with currency
     */
    public function getFormattedPrice(): string
    {
        $price = number_format($this->price, 0, ',', '.');
        return $price . ' ₫';
    }

    /**
     * Get billing cycle label in Vietnamese
     */
    public function getBillingCycleLabel(): string
    {
        return match($this->billing_cycle) {
            'monthly' => 'Hàng tháng',
            'yearly' => 'Hàng năm',
            default => $this->billing_cycle,
        };
    }

    /**
     * Get days remaining until expiration
     */
    public function getDaysRemaining(): ?int
    {
        if (!$this->expires_at) {
            return null; // No expiration
        }
        
        if ($this->expires_at->isPast()) {
            return 0; // Already expired
        }
        
        return now()->diffInDays($this->expires_at, false);
    }

    /**
     * Check if subscription is expiring soon (within specified days)
     */
    public function isExpiringSoon(int $days = 7): bool
    {
        if (!$this->expires_at || $this->expires_at->isPast()) {
            return false;
        }
        
        return $this->expires_at->diffInDays(now(), false) <= $days;
    }

    /**
     * Get plan order (for comparison)
     */
    public function getPlanOrder(): int
    {
        $planOrder = [
            'basic' => 0,
            '100gb' => 1,
            '200gb' => 2,
            '2tb' => 3,
        ];
        
        return $planOrder[$this->plan_id] ?? 0;
    }

    /**
     * Check if this subscription is higher tier than another
     */
    public function isHigherThan(Subscription $other): bool
    {
        return $this->getPlanOrder() > $other->getPlanOrder();
    }

    /**
     * Check if this subscription is lower tier than another
     */
    public function isLowerThan(Subscription $other): bool
    {
        return $this->getPlanOrder() < $other->getPlanOrder();
    }

    /**
     * Get formatted expiration date in Vietnamese
     */
    public function getFormattedExpiresAt(): ?string
    {
        if (!$this->expires_at) {
            return 'Không giới hạn';
        }
        
        $months = [
            1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5', 6 => '6',
            7 => '7', 8 => '8', 9 => '9', 10 => '10', 11 => '11', 12 => '12'
        ];
        
        $day = $this->expires_at->format('d');
        $month = $months[(int)$this->expires_at->format('n')] ?? $this->expires_at->format('n');
        $year = $this->expires_at->format('Y');
        
        return $day . ' thg ' . $month . ', ' . $year;
    }

    /**
     * Get formatted start date in Vietnamese
     */
    public function getFormattedStartsAt(): ?string
    {
        if (!$this->starts_at) {
            return null;
        }
        
        $months = [
            1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5', 6 => '6',
            7 => '7', 8 => '8', 9 => '9', 10 => '10', 11 => '11', 12 => '12'
        ];
        
        $day = $this->starts_at->format('d');
        $month = $months[(int)$this->starts_at->format('n')] ?? $this->starts_at->format('n');
        $year = $this->starts_at->format('Y');
        
        return $day . ' thg ' . $month . ', ' . $year;
    }

    /**
     * Get status label in Vietnamese
     */
    public function getStatusLabel(): string
    {
        if (!$this->is_active) {
            return 'Đã hủy';
        }
        
        if ($this->isExpired()) {
            return 'Đã hết hạn';
        }
        
        if ($this->payment_status === 'paid') {
            return 'Đang hoạt động';
        }
        
        return match($this->payment_status) {
            'pending' => 'Đang chờ thanh toán',
            'failed' => 'Thanh toán thất bại',
            default => 'Không xác định',
        };
    }

    /**
     * Get status badge class for Bootstrap
     */
    public function getStatusBadgeClass(): string
    {
        if (!$this->is_active) {
            return 'badge-secondary';
        }
        
        if ($this->isExpired()) {
            return 'badge-danger';
        }
        
        if ($this->payment_status === 'paid' && $this->is_active) {
            return 'badge-success';
        }
        
        return match($this->payment_status) {
            'pending' => 'badge-warning',
            'failed' => 'badge-danger',
            default => 'badge-secondary',
        };
    }

    /**
     * Get percentage of subscription period used
     */
    public function getUsagePercentage(): ?float
    {
        if (!$this->starts_at || !$this->expires_at) {
            return null;
        }
        
        $totalDays = $this->starts_at->diffInDays($this->expires_at);
        $usedDays = $this->starts_at->diffInDays(now());
        
        if ($totalDays <= 0) {
            return null;
        }
        
        return min(100, max(0, ($usedDays / $totalDays) * 100));
    }
}
