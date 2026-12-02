<?php

namespace App\Models;

use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Application extends Model
{
    use HasFactory;

    protected $table = 'applications';

    protected $fillable = [
        'user_id',
        'job_listing_id',
        'full_name',
        'phone',
        'email',
        'domicile',
        'cv_path',
        'status',
        'notes',
    ];

    public function setPhoneAttribute(mixed $value): void
    {
        $this->attributes['phone'] = PhoneNumber::normalize($value);
    }

    public function getPhoneDisplayAttribute(): string
    {
        return PhoneNumber::display($this->attributes['phone'] ?? null);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jobListing(): BelongsTo
    {
        return $this->belongsTo(JobListing::class, 'job_listing_id');
    }

    public function downloadUrl(): string
    {
        return route('applications.cv', $this);
    }

    public function canChangeStatus(): bool
    {
        return $this->status !== 'Dibatalkan';
    }
}
