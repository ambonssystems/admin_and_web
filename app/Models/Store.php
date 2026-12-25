<?php

namespace App\Models;

use App\Models\Concerns\PrivatePhoto;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Store extends Model
{
    // No single official format exists (it differs by state), so: capitals and digits, single - / . between parts, enough digits. Used by PHP and JS.
    public const LICENCE_REGEX = '^(?=(?:\D*\d){4})[A-Z0-9]+(?:[\-\/.][A-Z0-9]+)*$';
    public const PHARMACIST_REG_REGEX = '^(?=(?:\D*\d){3})[A-Z0-9]+(?:[\-\/.][A-Z0-9]+)*$';
    // First two digits of the India Post circles in use; 9x (army post) is left out.
    public const PINCODE_REGEX = '^(1[1-9]|2[0-8]|3[0-46-9]|4[0-9]|5[0-36-9]|6[0-47-9]|7[0-9]|8[0-5])[0-9]{4}$';

    use PrivatePhoto;

    /** State => its districts (the districts double as the city list on sign-up). */
    public static function districts(): array
    {
        return once(fn () => json_decode(file_get_contents(resource_path('data/districts.json')), true));
    }

    protected function pharmacistPhoto(): Attribute
    {
        return Attribute::get(fn () => $this->photoUrl('pharmacist_photo', 'pharmacist'));
    }

    protected $guarded = [];

    protected $hidden = ['password'];

    /** Words an owner cannot use for the admin address: the site itself uses them. */
    public const ADMIN_SLUG_TAKEN = ['login', 'store', 'partner', 'licence', 'photo', 'media', 'build', 'storage', 'uploads', 'websites', 'api', 'fonts', 'signup', 'theme-thumbs', 'support'];

    public function adminUrl(): string
    {
        return \App\Services\Tenancy::url($this) . '/' . ($this->admin_slug ?: 'admin');
    }

    public const CONSTITUTIONS = ['Proprietorship', 'Partnership', 'Private limited', 'LLP', 'Trust or society', 'Other'];
    public const QUALIFICATIONS = ['D.Pharm', 'B.Pharm', 'M.Pharm', 'Pharm.D'];

    /** Public store ID shown to the owner, e.g. AS-2045. */
    public function getCodeAttribute(): string
    {
        return 'AS-' . (2000 + $this->id);
    }

    protected $casts = ['trial_started_at' => 'datetime', 'trial_ends_at' => 'datetime', 'paused_at' => 'datetime', 'data_delete_at' => 'datetime', 'data_deleted_at' => 'datetime', 'paid_at' => 'datetime', 'plan_ends_at' => 'datetime', 'licence_history' => 'array', 'more_pharmacists' => 'array', 'doctors' => 'array'];

    /** Doctors to pick from at the counter. Until the list is first saved, it is the names used on earlier bills. */
    public function doctorList(): \Illuminate\Support\Collection
    {
        return collect($this->doctors ?? \App\Models\StoreBill::where('store_id', $this->id)->whereNotNull('doctor')->distinct()->pluck('doctor'))
            ->map(fn ($d) => (is_array($d) ? $d : ['name' => $d]) + ['degree' => null, 'address' => null])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    /** Adds a doctor, or fills in the degree and address of one already listed. */
    public function addDoctor(string $name, ?string $degree = null, ?string $address = null): void
    {
        $list = $this->doctorList();
        $i = $list->search(fn ($d) => mb_strtolower($d['name']) === mb_strtolower($name));
        if ($i === false) $list->push(compact('name', 'degree', 'address'));
        elseif ($degree || $address) $list[$i] = ['degree' => $degree ?: $list[$i]['degree'], 'address' => $address ?: $list[$i]['address']] + $list[$i];
        else return;
        $this->forceFill(['doctors' => $list->values()->all()])->save();
    }

    /** The free trial or the paid period is over. */
    public function isDue(): bool
    {
        if (in_array($this->site_status, ['trial', 'payment_pending', 'fsda_rejected'], true)) return (bool) $this->trial_ends_at?->isPast();

        return $this->site_status === 'live' && (bool) $this->plan_ends_at?->isPast();
    }

    /** Closed for the public (the owner still logs in; nothing is deleted). Stays so until a paid plan is approved. */
    public function isClosed(): bool
    {
        return $this->site_status === 'paused' || $this->paused_at !== null || $this->isDue();
    }

    /** The end date to warn about: set only inside the notice window chosen for the plan in Admin > Plans. */
    public function expiryNotice(): ?\Illuminate\Support\Carbon
    {
        $end = match (true) {
            in_array($this->site_status, ['trial', 'payment_pending', 'fsda_rejected'], true) => $this->trial_ends_at,
            $this->site_status === 'live' => $this->plan_ends_at,
            default => null,
        };
        $hours = (int) $this->plan?->notice_hours;

        return $end && $hours && $end->isFuture() && now()->addHours($hours)->gte($end) ? $end : null;
    }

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
    }}
