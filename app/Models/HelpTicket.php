<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One help chat of a store. The token (HT-1001) is what the store and the admin quote. */
class HelpTicket extends Model
{
    protected $guarded = [];

    protected $casts = ['needs_reply' => 'boolean', 'replied_at' => 'datetime'];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function messages()
    {
        return $this->hasMany(HelpMessage::class, 'ticket_id')->orderBy('id');
    }

    public function getTokenAttribute(): string
    {
        return 'HT-' . (1000 + $this->id);
    }

    /** Place in line while nobody has replied yet; null once our team has answered or the chat is closed. */
    public function queuePosition(): ?int
    {
        if ($this->status !== 'open' || $this->replied_at) return null;

        return static::where('status', 'open')->whereNull('replied_at')->where('id', '<', $this->id)->count() + 1;
    }

    public function thread(): array
    {
        return $this->messages->map(fn (HelpMessage $m) => ['id' => $m->id, 'file' => $m->file_name, 'from' => $m->sender, 'text' => $m->body, 'at' => $m->created_at->timezone('Asia/Kolkata')->format('j M, g:i A')])->all();
    }
}
