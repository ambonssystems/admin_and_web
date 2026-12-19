<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $guarded = [];

    protected $casts = ['is_trial' => 'boolean', 'is_active' => 'boolean', 'price' => 'float', 'setup_fee' => 'float'];

    public function planFeatures()
    {
        return $this->hasMany(PlanFeature::class);
    }

    /** Partner commission is paid only on paid plans. */
    public function commissionable(): bool
    {
        return !$this->is_trial && $this->price > 0;
    }

    /** Price per year, so monthly and yearly plans compare fairly (smallest to biggest). */
    public function yearlyPrice(): float
    {
        return $this->price * ($this->billing === 'monthly' ? 12 : 1) + $this->setup_fee;
    }

    /** [feature key => ['enabled' => bool, 'limit' => ?int]] */
    public function featureMap(): array
    {
        return $this->planFeatures()->join('features', 'features.id', '=', 'plan_features.feature_id')
            ->get(['features.key', 'plan_features.enabled', 'plan_features.limit_value'])
            ->mapWithKeys(fn ($r) => [$r->key => ['enabled' => (bool) $r->enabled, 'limit' => $r->limit_value]])->all();
    }
}
