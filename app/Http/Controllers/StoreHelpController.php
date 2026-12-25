<?php

namespace App\Http\Controllers;

use App\Models\HelpMessage;
use App\Models\HelpTicket;
use App\Models\Store;
use App\Services\HelpFile;
use App\Services\Support;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** "Ask for help": the logged-in store's chat with our team. A store only ever sees its own. */
class StoreHelpController extends Controller
{
    private function store(Request $r): Store
    {
        $s = Store::find($r->session()->get('store_id'));
        abort_unless($s, 403);

        return $s;
    }

    private function state(Store $s): JsonResponse
    {
        $t = HelpTicket::where('store_id', $s->id)->where('status', 'open')->latest('id')->first();   // a closed chat is gone for the store; the admin keeps it

        return response()->json(['ticket' => $t ? ['token' => $t->token, 'open' => $t->status === 'open', 'position' => $t->queuePosition(), 'messages' => $t->thread(),
            'allowed_until' => Support::allowedUntil($s), 'asked' => self::asked($t)] : null]);
    }

    /** Support asked in this chat and the owner has not answered yet. */
    private static function asked(HelpTicket $t): bool
    {
        return $t->messages()->where('sender', 'ask')->whereNull('answered_at')->exists();
    }

    /** The owner answers in the chat: allow (for this chat only), refuse, or stop again. */
    public function permission(Request $request): JsonResponse
    {
        $s = $this->store($request);
        $answer = $request->validate(['answer' => ['required', 'in:allow,no,stop']])['answer'];
        $t = HelpTicket::where('store_id', $s->id)->where('status', 'open')->latest('id')->firstOrFail();
        if ($answer === 'stop') {
            Support::revoke($s->id);
            $text = 'I stopped the permission.';
        } else {
            abort_unless(self::asked($t), 422, 'There is no request to answer.');
            $t->messages()->where('sender', 'ask')->update(['answered_at' => now()]);
            if ($answer === 'allow') {
                DB::table('support_grants')->insert(['store_id' => $s->id, 'consent' => Support::CONSENT, 'expires_at' => now()->addHours(Support::HOURS), 'created_at' => now(), 'updated_at' => now()]);
            }
            $text = $answer === 'allow' ? 'Yes, I allow it.' : 'No, I do not allow it.';
        }
        Support::log($s, 'Store owner', $text);
        $t->messages()->create(['sender' => 'user', 'body' => $text]);
        $t->update(['needs_reply' => true]);

        return $this->state($s);
    }

    public function show(Request $request): JsonResponse
    {
        return $this->state($this->store($request));
    }

    /** A file from this store's own chats; anyone else's is a 404. */
    public function file(Request $request, int $message): StreamedResponse
    {
        $s = $this->store($request);

        return HelpFile::download(HelpMessage::whereIn('ticket_id', HelpTicket::where('store_id', $s->id)->where('status', 'open')->select('id'))->findOrFail($message));
    }

    /** The first message opens a ticket (the help token); later ones go into the same open ticket. */
    public function send(Request $request): JsonResponse
    {
        $s = $this->store($request);
        $d = $request->validate([
            'message' => ['required_without:file', 'nullable', 'string', 'max:1000', new \App\Rules\Plain('text')],
            'file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ], ['message.required_without' => 'Write your message or attach a file.', 'file.mimes' => 'Send a JPG, PNG, WebP or PDF file.', 'file.max' => 'The file must be 2 MB or smaller.', 'file.uploaded' => 'The file must be 2 MB or smaller.']);
        $file = $request->hasFile('file') ? HelpFile::store($request->file('file')) : [];
        $ticket = DB::transaction(function () use ($s, $d, $file) {
            Store::whereKey($s->id)->lockForUpdate()->first();   // two tabs cannot open two tickets
            $t = HelpTicket::where('store_id', $s->id)->where('status', 'open')->first() ?? HelpTicket::create(['store_id' => $s->id]);
            $t->messages()->create(['sender' => 'user', 'body' => trim((string) ($d['message'] ?? ''))] + $file);
            $t->update(['needs_reply' => true]);

            return $t;
        });
        // the bot answers until a person has replied; the chat still waits for the team
        $text = trim((string) ($d['message'] ?? ''));
        if ($text !== '' && !$ticket->replied_at && \App\Models\MarketingSetting::getVal('helpbot_enabled') === '1' && ($a = \App\Services\HelpBot::answer($text))) {
            $ticket->messages()->create(['sender' => 'bot', 'body' => $a]);
        }

        return $this->state($s);
    }
}
