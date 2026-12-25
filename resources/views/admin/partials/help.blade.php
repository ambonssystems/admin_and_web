{{-- CUSTOMER HELP: store chats, the store beside each chat, and (admin) the bot, support staff and QR codes --}}
<div id="mainTab-help" class="hidden space-y-5">
    <div>
        <h1 class="font-display font-semibold text-[26px] sm:text-[32px] leading-tight text-ink">Customer Help</h1>
        <p class="text-sm text-mute mt-0.5">Stores asking for help. Closed chats stay here until the admin deletes them.</p>
    </div>
    @include('partials.help-desk')
    <div class="grid lg:grid-cols-3 gap-4 items-start">
        <x-admin-card title="Chat bot" subtitle="Answers first in the store chat, from the notes you write.">
            <form id="botForm" class="grid gap-3">
                <label class="flex items-center gap-2 text-sm text-ink"><input type="checkbox" name="enabled" class="w-4 h-4 accent-blue">Bot answers store chats</label>
                <p id="botNoKey" hidden class="text-xs text-danger">Add the OpenAI API key in the AI bot settings first. The bot uses the same key.</p>
                <label class="grid gap-1 text-xs text-mute">Training notes (questions and answers, how things work)<textarea name="training" rows="10" maxlength="40000" class="rounded-xl border border-line bg-paper px-3 py-2 text-sm text-ink"></textarea></label>
                <button class="btn btn-sm bg-blue text-blueink justify-self-start">Save</button>
                <label class="grid gap-1 text-xs text-mute">Test a question<input name="question" maxlength="1000" class="h-[38px] rounded-xl border border-line bg-paper px-3 text-sm text-ink"></label>
                <button type="button" id="botAsk" class="btn btn-sm border border-line bg-paper text-ink justify-self-start">Ask the bot</button>
                <p id="botAnswer" class="text-sm text-ink whitespace-pre-wrap" aria-live="polite"></p>
            </form>
        </x-admin-card>
        <x-admin-card title="Support staff" subtitle="They sign in at /support with a code on their email. Terminal is for technical support only.">
            <form id="staffForm" class="grid gap-2 mb-3">
                <input name="staff_name" required maxlength="120" placeholder="Name" aria-label="Name" class="h-[38px] rounded-xl border border-line bg-paper px-3 text-sm text-ink">
                <input name="email" type="email" required maxlength="190" placeholder="Email" aria-label="Email" class="h-[38px] rounded-xl border border-line bg-paper px-3 text-sm text-ink">
                <select name="type" aria-label="Type" class="h-[38px] rounded-xl border border-line bg-paper px-3 text-sm text-ink"><option value="support">Support</option><option value="technical">Technical support</option></select>
                <label class="flex items-center gap-2 text-sm text-ink"><input type="checkbox" name="is_active" checked class="w-4 h-4 accent-blue">Active</label>
                <button class="btn btn-sm bg-blue text-blueink justify-self-start">Save</button>
            </form>
            <div id="staffList" class="grid gap-2 max-h-[420px] overflow-y-auto"></div>
        </x-admin-card>
        <x-admin-card title="Store QR codes" subtitle="Switch one off and its scans stop opening the store.">
            <div id="qrList" class="grid gap-2 max-h-[640px] overflow-y-auto"></div>
        </x-admin-card>
    </div>
</div>
