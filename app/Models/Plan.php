<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $guarded = [];

    protected $casts = ['is_trial' => 'boolean', 'is_active' => 'boolean', 'contact_only' => 'boolean', 'price' => 'float', 'setup_fee' => 'float'];

    public function planFeatures()
    {
        return $this->hasMany(PlanFeature::class);
    }

    /** The moment a trial that starts at $from ends: weeks + days + hours set in Admin > Plans. */
    public function trialEnd(\Illuminate\Support\Carbon $from): \Illuminate\Support\Carbon
    {
        return $from->copy()->addWeeks((int) $this->trial_weeks)->addDays((int) $this->trial_days)->addHours((int) $this->trial_hours);
    }

    /** "3 weeks", "1 week 2 days", "36 hours" from a number of hours. */
    public static function lengthLabel(int $totalHours): string
    {
        $parts = [];
        foreach ([['week', intdiv($totalHours, 168)], ['day', intdiv($totalHours % 168, 24)], ['hour', $totalHours % 24]] as [$w, $n]) {
            if ($n > 0) $parts[] = $n . ' ' . \Illuminate\Support\Str::plural($w, $n);
        }

        return $parts ? implode(' ', $parts) : '0 hours';
    }

    public function trialLabel(): string
    {
        return self::lengthLabel((int) $this->trial_weeks * 168 + (int) $this->trial_days * 24 + (int) $this->trial_hours);
    }

    /** What a plan shows instead of a number while the price is open or the plan is custom. */
    public function priceText(): string
    {
        if ($this->contact_only) return 'Contact our team';
        if ($this->is_trial) return 'Free';

        return $this->price > 0 ? '₹' . number_format($this->price, $this->price == floor($this->price) ? 0 : 2) . ' / ' . ($this->billing === 'monthly' ? 'month' : 'year') : 'Price to be announced';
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
