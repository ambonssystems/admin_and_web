<?php

namespace App\Models;

use App\Models\Concerns\PrivatePhoto;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Store extends Model
{
    use PrivatePhoto;

    protected function pharmacistPhoto(): Attribute
    {
        return Attribute::get(fn () => $this->photoUrl('pharmacist_photo', 'pharmacist'));
    }

    protected $guarded = [];

    /** Public store ID shown to the owner, e.g. AS-2045. */
    public function getCodeAttribute(): string
    {
        return 'AS-' . (2000 + $this->id);
    }

    protected $casts = ['trial_started_at' => 'datetime', 'trial_ends_at' => 'datetime', 'paused_at' => 'datetime', 'data_delete_at' => 'datetime', 'data_deleted_at' => 'datetime', 'paid_at' => 'datetime'];

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function selectedPlan()
    {
        return $this->belongsTo(Plan::class, 'selected_plan_id');
    }

    /** Feature switch from the store's plan. A paused site has no features. */
    public function can(string $feature): bool
    {
        return \App\Services\Entitlements::can($this, $feature);
    }

    /** Numeric limit of a feature; null = unlimited (or no plan: 0 via can()). */
    public function limit(string $feature): ?int
    {
        return \App\Services\Entitlements::limit($this, $feature);
    }

    /** Partner commission applies only once a paid plan is live. */
    public function commissionable(): bool
    {
        return $this->site_status === 'live' && (bool) $this->plan?->commissionable();
    }
}
