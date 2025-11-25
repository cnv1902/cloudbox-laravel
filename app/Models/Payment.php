<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $subscription_id
 * @property string $plan_id
 * @property string $plan_name
 * @property int $storage_gb
 * @property string $billing_cycle
 * @property float $amount
 * @property string $currency
 * @property string $payment_method
 * @property string $payment_status
 * @property string|null $transaction_id
 * @property string|null $vnpay_txn_ref
 * @property string|null $vnpay_response
 * @property \Illuminate\Support\Carbon|null $paid_at
 * @property string|null $notes
 * @property-read User $user
 * @property-read Subscription|null $subscription
 */
class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'subscription_id',
        'plan_id',
        'plan_name',
        'storage_gb',
        'billing_cycle',
        'amount',
        'currency',
        'payment_method',
        'payment_status',
        'transaction_id',
        'vnpay_txn_ref',
        'vnpay_response',
        'paid_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'amount' => 'decimal:2',
        ];
    }

    /**
     * Get the user that owns the payment.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the subscription associated with the payment.
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * Check if payment is completed
     */
    public function isCompleted(): bool
    {
        return $this->payment_status === 'completed';
    }

    /**
     * Check if payment is pending
     */
    public function isPending(): bool
    {
        return $this->payment_status === 'pending';
    }

    /**
     * Check if payment failed
     */
    public function isFailed(): bool
    {
        return $this->payment_status === 'failed';
    }

    /**
     * Check if payment is processing
     */
    public function isProcessing(): bool
    {
        return $this->payment_status === 'processing';
    }

    /**
     * Check if payment is cancelled
     */
    public function isCancelled(): bool
    {
        return $this->payment_status === 'cancelled';
    }

    /**
     * Scope: Get completed payments
     */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('payment_status', 'completed');
    }

    /**
     * Scope: Get pending payments
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('payment_status', 'pending');
    }

    /**
     * Scope: Get failed payments
     */
    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('payment_status', 'failed');
    }

    /**
     * Scope: Get processing payments
     */
    public function scopeProcessing(Builder $query): Builder
    {
        return $query->where('payment_status', 'processing');
    }

    /**
     * Scope: Get payments by user
     */
    public function scopeByUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope: Get recent payments
     */
    public function scopeRecent(Builder $query, int $days = 30): Builder
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    /**
     * Scope: Get payments by plan
     */
    public function scopeByPlan(Builder $query, string $planId): Builder
    {
        return $query->where('plan_id', $planId);
    }

    /**
     * Scope: Get payments by billing cycle
     */
    public function scopeByBillingCycle(Builder $query, string $billingCycle): Builder
    {
        return $query->where('billing_cycle', $billingCycle);
    }

    /**
     * Scope: Get payments by payment method
     */
    public function scopeByPaymentMethod(Builder $query, string $method): Builder
    {
        return $query->where('payment_method', $method);
    }

    /**
     * Get formatted amount with currency
     */
    public function getFormattedAmount(): string
    {
        $amount = number_format($this->amount, 0, ',', '.');
        $currency = $this->currency === 'VND' ? '₫' : $this->currency;
        return $amount . ' ' . $currency;
    }

    /**
     * Get status label in Vietnamese
     */
    public function getStatusLabel(): string
    {
        return match($this->payment_status) {
            'completed' => 'Thành công',
            'pending' => 'Đang chờ',
            'processing' => 'Đang xử lý',
            'failed' => 'Thất bại',
            'cancelled' => 'Đã hủy',
            default => 'Không xác định',
        };
    }

    /**
     * Get status badge class for Bootstrap
     */
    public function getStatusBadgeClass(): string
    {
        return match($this->payment_status) {
            'completed' => 'badge-success',
            'pending' => 'badge-warning',
            'processing' => 'badge-info',
            'failed' => 'badge-danger',
            'cancelled' => 'badge-secondary',
            default => 'badge-secondary',
        };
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
     * Get payment method label in Vietnamese
     */
    public function getPaymentMethodLabel(): string
    {
        return match($this->payment_method) {
            'vnpay' => 'VNPay',
            'momo' => 'MoMo',
            'zalopay' => 'ZaloPay',
            'bank' => 'Chuyển khoản ngân hàng',
            default => ucfirst($this->payment_method),
        };
    }

    /**
     * Get VNPay response data as array
     */
    public function getVnpayResponseData(): ?array
    {
        if (empty($this->vnpay_response)) {
            return null;
        }
        
        $data = json_decode($this->vnpay_response, true);
        return is_array($data) ? $data : null;
    }

    /**
     * Get days since payment was created
     */
    public function getDaysSinceCreated(): int
    {
        return $this->created_at->diffInDays(now());
    }

    /**
     * Get days since payment was completed
     */
    public function getDaysSincePaid(): ?int
    {
        if (!$this->paid_at) {
            return null;
        }
        return $this->paid_at->diffInDays(now());
    }
}
