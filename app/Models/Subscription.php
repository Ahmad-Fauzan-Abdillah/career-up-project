<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class Subscription extends Model
{
    use HasFactory;

    protected $table = 'subscriptions';

    protected $fillable = [
        'user_id',
        'confirmed_by',
        'training_id',
        'plan_type',
        'price',
        'payment_method',
        'payment_proof',
        'unique_code',
        'status',
        'valid_until',
        'confirmed_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'valid_until' => 'date',
            'confirmed_at' => 'datetime',
            'price' => 'integer',
            'unique_code' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Subscription $subscription): void {
            if (! $subscription->isDirty('status')
                || $subscription->status !== 'aktif'
                || $subscription->getOriginal('status') !== 'pending') {
                return;
            }

            $months = config("subscription.plans.{$subscription->plan_type}.months");
            if (! is_int($months) || $months < 1) {
                throw new LogicException('Durasi paket langganan tidak valid.');
            }

            $subscription->valid_until = today()->addMonths($months);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function premiumEnrollmentCount(): int
    {
        if (! $this->valid_until) {
            return 0;
        }

        $startsAt = $this->confirmed_at ?? $this->created_at;
        if (! $startsAt) {
            return 0;
        }

        return TrainingEnrollment::query()
            ->where('user_id', $this->user_id)
            ->whereHas('training', fn ($query) => $query->where('category', 'Premium'))
            ->whereBetween('created_at', [$startsAt, $this->valid_until->copy()->endOfDay()])
            ->count();
    }

    public function coversTrainingSchedule(Training $training): bool
    {
        if (! $this->valid_until) {
            return false;
        }

        $classEndsAt = $training->endAt()
            ?? $training->schedule_date?->copy()->endOfDay();

        return $classEndsAt !== null
            && $classEndsAt->lessThanOrEqualTo($this->valid_until->copy()->endOfDay());
    }

    public function isActiveDuringTraining(Training $training): bool
    {
        if ($this->status !== 'aktif' || ! $this->valid_until) {
            return false;
        }

        $startsAt = $training->startAt();
        $endsAt = $training->endAt() ?? $training->schedule_date?->copy()->endOfDay();
        $subscriptionStartsAt = $this->confirmed_at ?? $this->created_at;

        return $startsAt !== null
            && $endsAt !== null
            && $subscriptionStartsAt !== null
            && $subscriptionStartsAt->lessThanOrEqualTo($startsAt)
            && $this->valid_until->copy()->endOfDay()->greaterThanOrEqualTo($endsAt);
    }

    public function plan(): array
    {
        return config("subscription.plans.{$this->plan_type}", []);
    }

    public function remainingPremiumEnrollments(): ?int
    {
        $limit = $this->plan()['premium_limit'] ?? null;

        return $limit === null ? null : max(0, $limit - $this->premiumEnrollmentCount());
    }
}
