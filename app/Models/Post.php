<?php

namespace App\Models;

use App\Models\Enums\SalaryCurrency;
use App\Models\Enums\SalaryPeriod;
use Database\Factories\PostFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'title',
        'content',
        'full_content',
        'is_active',
        'is_paid',
        'is_featured',
        'is_free',
        'payment_intent_id',
        'payment_status',
        'paid_at',
        'published_at',
        'expires_at',
        'paused_remaining_seconds',
        'company_name',
        'company_logo',
        'application_link',
        'application_email',
        'salary_min_amount',
        'salary_max_amount',
        'salary_currency',
        'salary_period',
    ];

    /**
     * The attribute casts.
     *
     * @var array<string,string>
     */
    protected $casts = [
        'is_active' => 'boolean',
        'is_paid' => 'boolean',
        'is_featured' => 'boolean',
        'is_free' => 'boolean',
        'paid_at' => 'datetime',
        'published_at' => 'datetime',
        'expires_at' => 'datetime',
        'paused_remaining_seconds' => 'integer',
        'salary_min_amount' => 'integer',
        'salary_max_amount' => 'integer',
        'salary_currency' => SalaryCurrency::class,
        'salary_period' => SalaryPeriod::class,
    ];

    /**
     * @var array<int, string>
     */
    protected $appends = [
        'company_logo_url',
    ];

    public function hasSalaryRange(): bool
    {
        return ($this->salary_min_amount !== null)
            && ($this->salary_max_amount !== null)
            && ($this->salary_currency !== null)
            && ($this->salary_period !== null);
    }

    public function getFormattedSalaryRangeAttribute(): ?string
    {
        if (! $this->hasSalaryRange()) {
            return null;
        }

        $currency = $this->salary_currency?->value;
        $period = $this->salary_period?->label();
        $minimum = $this->formatSalaryAmount($this->salary_min_amount);
        $maximum = $this->formatSalaryAmount($this->salary_max_amount);

        $range = $minimum === $maximum
            ? "{$currency} {$minimum}"
            : "{$currency} {$minimum} - {$maximum}";

        return "{$range} {$period}";
    }

    /**
     * Get the user that owns the post.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The tags that belong to the post.
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    protected function formatSalaryAmount(int $amount): string
    {
        return number_format($amount / 100, 2, '.', ',');
    }

    public function getCompanyLogoUrlAttribute(): ?string
    {
        if (! $this->company_logo) {
            return null;
        }

        // If value is already an absolute URL (http/https) or a data URI, return as-is
        if (preg_match('/^(https?:)?\/\//i', $this->company_logo) || str_starts_with($this->company_logo, 'data:')) {
            return $this->company_logo;
        }

        $disk = Storage::disk('public');

        // If the file exists on the configured public disk, return its URL
        if ($disk->exists($this->company_logo)) {
            return $disk->url($this->company_logo);
        }

        // Fallback to a local placeholder asset so the UI never shows a broken image
        return asset('images/company-placeholder.svg');
    }

    /**
     * Normalize and persist the `application_link` value.
     *
     * Behavior:
     * - Ensure mailto links are stored using `mailto:`
     * - Preserve other schemes (http(s):) as provided
     * - Convert plain emails to `mailto:{email}`
     * - Prepend `https://` for bare hostnames/URLs without a scheme
     */
    public function setApplicationLinkAttribute(?string $value): void
    {
        if ($value === null) {
            $this->attributes['application_link'] = null;

            return;
        }

        $value = trim($value);

        // Normalize any mailto variant to use standard `mailto:` form
        if (preg_match('/^mailto:(?:\/\/)?/i', $value)) {
            $value = preg_replace('/^mailto:(?:\/\/)?/i', 'mailto:', $value);

            $this->attributes['application_link'] = $value;

            return;
        }

        // If value already contains a scheme (http:, https:, etc.) keep as-is
        if (preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:/', $value)) {
            $this->attributes['application_link'] = $value;

            return;
        }

        // If it looks like an email address, convert to mailto:
        if (str_contains($value, '@')) {
            $this->attributes['application_link'] = 'mailto:'.$value;

            return;
        }

        // Otherwise assume it's a website and prepend https://
        $this->attributes['application_link'] = 'https://'.$value;
    }

    /**
     * Normalize legacy stored values when reading.
     */
    public function getApplicationLinkAttribute(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return preg_replace('/^mailto:\/\//i', 'mailto:', $value);
    }

    /**
     * Activate a post as a paid post (called on successful payment).
     */
    public function activateAsPaid(bool $boost = false): void
    {
        $this->is_paid = true;
        $this->payment_status = 'paid';
        $this->paid_at = now();
        $this->is_active = true;
        $this->published_at = now();
        $this->expires_at = now()->addDays(30);
        $this->paused_remaining_seconds = null;

        if ($boost) {
            $this->is_featured = true;
        }

        $this->save();
    }

    /**
     * Activate a post as a free post (free users).
     * We resume paused time if available, otherwise grant a fresh 30-day window.
     */
    public function activateAsFree(): void
    {
        $this->is_free = true;
        $this->is_paid = false;
        $this->payment_status = 'free';
        $this->is_active = true;
        $this->published_at = now();

        if ($this->paused_remaining_seconds) {
            $this->expires_at = now()->addSeconds($this->paused_remaining_seconds);
            $this->paused_remaining_seconds = null;
        } else {
            $this->expires_at = now()->addDays(30);
        }

        $this->save();
    }

    /**
     * Pause a post (user deactivated). Store remaining seconds so it can be resumed.
     */
    public function pause(): void
    {
        $remaining = null;

        if ($this->expires_at) {
            $difference = $this->expires_at->diffInSeconds(now());

            if ($difference > 0) {
                $remaining = $difference;
            }
        }

        // Perform a direct DB update to avoid observer recursion and ensure values are persisted atomically.
        DB::table('posts')
            ->where('id', $this->id)
            ->update([
                'is_active' => false,
                'published_at' => null,
                'expires_at' => null,
                'paused_remaining_seconds' => $remaining,
                'updated_at' => now(),
            ]);

        $this->refresh();

        // Ensure model instance reflects the computed remaining value in memory (defensive).
        $this->paused_remaining_seconds = $remaining;
    }

    /**
     * Resume a paused post. Restores remaining time if available.
     */
    public function resume(): void
    {
        if ($this->paused_remaining_seconds && $this->paused_remaining_seconds > 0) {
            $this->published_at = now();
            $this->expires_at = now()->addSeconds($this->paused_remaining_seconds);
            $this->paused_remaining_seconds = null;
            $this->is_active = true;
            $this->save();

            return;
        }

        // If there's no paused remaining seconds, treat as fresh activation depending on free/paid
        if ($this->is_free) {
            $this->activateAsFree();

            return;
        }

        // For paid posts without paused time, reactivation requires valid paid state and won't be allowed here.
        throw new AuthorizationException('Reactivation requires payment');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && now()->gt($this->expires_at);
    }
}
