<?php

namespace App\Http\Controllers;

use App\Models\HelpMessage;
use App\Models\HelpTicket;
use App\Models\MarketingSetting;
use App\Models\Store;
use App\Services\HelpFile;
use App\Services\Support;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The stores' help chats, for the admin (Customer Help) and for support staff (/support). Only the admin deletes. */
class HelpAdminController extends Controller
{
    public const FLAGS = ['delete_request' => 'Delete requested', 'dispute' => 'Dispute raised', 'unsolved' => 'Query not solved'];

    private function overview(string $message = ''): JsonResponse
    {
        $request = request();
        $admin = Support::isAdmin($request);
        $staff = $admin ? null : Support::staff($request);
        $open = HelpTicket::with(['store.plan', 'messages'])->where('status', 'open')->orderByDesc('needs_reply')->orderBy('id')->get();
        $closed = HelpTicket::with(['store.plan', 'messages'])->where('status', 'closed')->orderByRaw('flag IS NULL')->orderByDesc('id')->limit(50)->get();
        $tickets = $open->concat($closed)->map(function (HelpTicket $t) {
            $s = $t->store;

            return [
                'id' => $t->id, 'token' => $t->token, 'open' => $t->status === 'open', 'needs_reply' => $t->status === 'open' && $t->needs_reply, 'messages' => $t->thread(),
                'flag' => $t->flag ? self::FLAGS[$t->flag] . ($t->flag_by ? ' · ' . $t->flag_by : '') : null,
                'store' => $s ? $s->only(['id', 'store_name', 'owner_name', 'mobile', 'email']) + ['code' => $s->code, 'site' => $s->subdomain ? \App\Services\Tenancy::url($s) : null,
                    'plan' => $s->plan?->name, 'city' => trim($s->city . ($s->state ? ', ' . $s->state : '')), 'status' => $s->site_status, 'licence' => $s->drug_licence_no,
                    'qr' => \App\Models\StoreQr::where('store_id', $s->id)->first()?->link(), 'allowed_until' => Support::allowedUntil($s), 'terminal_on' => (bool) $s->terminal_on] : null,
            ];
        });

        return response()->json(['tickets' => $tickets, 'message' => $message, 'me' => [
            'admin' => $admin, 'terminal' => $admin || $staff?->type === 'technical',
            'commands' => Support::COMMANDS,
        ]]);
    }

    public function index(): JsonResponse
    {
        return $this->overview();
    }

    public function file(HelpMessage $message)
    {
        return HelpFile::download($message);
    }

    public function reply(Request $request, HelpTicket $ticket): JsonResponse
    {
        $d = $request->validate([
            'message' => ['required_without:file', 'nullable', 'string', 'max:1000', new \App\Rules\Plain('text')],
            'file' => ['nullable', 'file', 'max:5120'],
        ], ['message.required_without' => 'Write a reply or attach a file.', 'file.max' => 'The file must be 5 MB or smaller.', 'file.uploaded' => 'The upload failed. Try a smaller file.']);
        if ($ticket->status !== 'open') return response()->json(['message' => 'This chat is closed.'], 422);
        $file = $request->hasFile('file') ? HelpFile::store($request->file('file'), true) : [];
        $ticket->messages()->create(['sender' => 'admin', 'body' => trim((string) ($d['message'] ?? ''))] + $file);
        $ticket->update(['needs_reply' => false, 'replied_at' => now()]);

        return $this->overview('Reply sent.');
    }

    public function close(HelpTicket $ticket): JsonResponse
    {
        $ticket->update(['status' => 'closed', 'needs_reply' => false]);
        Support::revoke($ticket->store_id);   // permission never outlives its chat

        return $this->overview('Chat closed.');
    }

    /** Ask the store, inside the chat, to let support in. */
    public function ask(Request $request, HelpTicket $ticket): JsonResponse
    {
        if ($ticket->status !== 'open') return response()->json(['message' => 'This chat is closed.'], 422);
        if ($ticket->messages()->where('sender', 'ask')->whereNull('answered_at')->exists()) return response()->json(['message' => 'Already asked. Waiting for the store.'], 422);
        $ticket->messages()->create(['sender' => 'ask', 'body' => Support::CONSENT]);
        $ticket->update(['needs_reply' => false, 'replied_at' => now()]);
        if ($ticket->store) Support::log($ticket->store, Support::who($request), 'Asked for permission');

        return $this->overview('Permission asked in the chat.');
    }

    public function flag(Request $request, HelpTicket $ticket): JsonResponse
    {
        $d = $request->validate(['flag' => ['nullable', 'in:' . implode(',', array_keys(self::FLAGS))]]);
        abort_if(empty($d['flag']) && !Support::isAdmin($request), 403);   // only the admin clears a flag
        $ticket->update(['flag' => $d['flag'] ?? null, 'flag_by' => empty($d['flag']) ? null : Support::who($request)]);

        return $this->overview(empty($d['flag']) ? 'Flag cleared.' : self::FLAGS[$d['flag']] . '.');
    }

    /** Admin only (the route has RequireAdmin): the chat and its files are gone for good. */
    public function destroy(HelpTicket $ticket): JsonResponse
    {
        foreach ($ticket->messages as $m) if ($m->file_path) \Illuminate\Support\Facades\Storage::disk('local')->delete($m->file_path);
        $ticket->messages()->delete();
        $ticket->delete();
        Support::revoke($ticket->store_id);

        return $this->overview('Chat deleted.');
    }

    public function run(Request $request, Store $store): JsonResponse
    {
        abort_unless(Support::isAdmin($request) || Support::staff($request)?->type === 'technical', 403, 'Only technical support can run commands.');
        abort_unless(Support::allowedUntil($store), 403, 'The store has not allowed support access.');
        $command = $request->validate(['command' => ['required', 'string']])['command'];

        return response()->json(['output' => Support::run($store, $command, Support::who($request))]);
    }

    /** "Open store panel": the store's own panel in this browser, only while the owner's permission runs. */
    public function open(Request $request, Store $store): JsonResponse
    {
        abort_unless(Support::allowedUntil($store), 403, 'The store has not allowed support access.');
        $who = Support::who($request);
        $request->session()->forget(['partner_id', 'test_user_id']);
        $request->session()->put(['store_id' => $store->id, 'support_store' => $store->id]);
        Support::log($store, $who, 'Opened the store panel');

        return response()->json(['redirect' => route('store.dashboard')]);
    }

    /** Admin only: whether this store's owner sees the command buttons. */
    public function terminalSwitch(Request $request, Store $store): JsonResponse
    {
        $store->forceFill(['terminal_on' => $request->validate(['on' => ['required', 'boolean']])['on']])->save();

        return $this->overview($store->terminal_on ? 'The store now sees the commands.' : 'Commands hidden from the store.');
    }

    public function botShow(): JsonResponse
    {
        return response()->json(['enabled' => MarketingSetting::getVal('helpbot_enabled') === '1', 'training' => (string) MarketingSetting::getVal('helpbot_training'),
            'has_key' => (string) MarketingSetting::getVal('openai_api_key') !== '']);
    }

    public function botSave(Request $request): JsonResponse
    {
        $d = $request->validate(['enabled' => ['required', 'boolean'], 'training' => ['nullable', 'string', 'max:40000']]);
        MarketingSetting::setVal('helpbot_enabled', $d['enabled'] ? '1' : '0', (bool) $d['enabled'], 'helpbot');
        MarketingSetting::setVal('helpbot_training', trim((string) ($d['training'] ?? '')), true, 'helpbot');

        return response()->json(['message' => 'Bot settings saved.']);
    }

    public function botTest(Request $request): JsonResponse
    {
        $d = $request->validate(['question' => ['required', 'string', 'max:1000']]);
        $a = \App\Services\HelpBot::answer($d['question']);

        return response()->json(['answer' => $a ?? 'No answer. Check the API key in the AI bot settings and write some training text.']);
    }
}
