<?php

namespace App\Http\Controllers;

use App\Models\HelpTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Admin > Customer Help: the stores' help chats, oldest waiting first. */
class HelpAdminController extends Controller
{
    private function overview(string $message = ''): JsonResponse
    {
        $open = HelpTicket::with(['store.plan', 'messages'])->where('status', 'open')->orderByDesc('needs_reply')->orderBy('id')->get();
        $closed = HelpTicket::with(['store.plan', 'messages'])->where('status', 'closed')->orderByDesc('id')->limit(20)->get();
        $tickets = $open->concat($closed)->map(fn (HelpTicket $t) => [
            'id' => $t->id, 'token' => $t->token, 'open' => $t->status === 'open', 'needs_reply' => $t->status === 'open' && $t->needs_reply, 'messages' => $t->thread(),
            'store' => $t->store ? $t->store->only(['store_name', 'owner_name', 'mobile', 'email']) + ['code' => $t->store->code, 'site' => $t->store->subdomain ? \App\Services\Tenancy::url($t->store) : null,
                'plan' => $t->store->plan?->name, 'city' => trim($t->store->city . ($t->store->state ? ', ' . $t->store->state : '')), 'status' => $t->store->site_status, 'licence' => $t->store->drug_licence_no,
                'qr' => \App\Models\StoreQr::where('store_id', $t->store->id)->first()?->link()] : null,
        ]);

        return response()->json(['tickets' => $tickets, 'message' => $message]);
    }

    public function index(): JsonResponse
    {
        return $this->overview();
    }

    public function file(\App\Models\HelpMessage $message)
    {
        return \App\Services\HelpFile::download($message);
    }

    public function reply(Request $request, HelpTicket $ticket): JsonResponse
    {
        $d = $request->validate(['message' => ['required', 'string', 'max:1000', new \App\Rules\Plain('text')]], ['message.required' => 'Write a reply.']);
        if ($ticket->status !== 'open') return response()->json(['message' => 'This chat is closed.'], 422);
        $ticket->messages()->create(['sender' => 'admin', 'body' => trim($d['message'])]);
        $ticket->update(['needs_reply' => false, 'replied_at' => now()]);

        return $this->overview('Reply sent.');
    }

    public function close(HelpTicket $ticket): JsonResponse
    {
        $ticket->update(['status' => 'closed', 'needs_reply' => false]);

        return $this->overview('Chat closed.');
    }
}
