{{-- SECURITY and SCALING --}}
<div id="mainTab-security" class="hidden space-y-5">
    <div>
        <h1 class="font-display font-semibold text-[26px] sm:text-[32px] leading-tight text-ink">Security</h1>
        <p class="text-sm text-mute mt-0.5">Bad requests on the admin, store and partner side, and blocked addresses.</p>
    </div>
    <x-admin-card title="Blocked addresses" subtitle="An address with 30 bad requests in 10 minutes is blocked for an hour by itself.">
        <form id="secForm" class="flex gap-3 flex-wrap items-center">
            <input name="ip" maxlength="45" placeholder="IP address" aria-label="IP address to block" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full sm:w-64">
            <x-admin-button type="submit" variant="primary" class="!min-h-[42px] !px-4 text-sm">Block</x-admin-button>
            <span id="secMine" class="text-xs text-mute"></span>
        </form>
        <div id="secBlocked" class="grid gap-2 mt-3"></div>
    </x-admin-card>
    <x-admin-card title="Store password resets" subtitle="Forgot password and password guessing on store logins: the owner, or an attack?">
        <div class="overflow-auto max-h-[320px]"><table class="w-full text-sm"><tbody id="secResets"></tbody></table></div>
    </x-admin-card>
    <x-admin-card title="Recent events" subtitle="Failed logins, scans for hidden files, licence download tries and more.">
        <div class="flex items-center gap-3 flex-wrap mb-2">
            <select id="secKind" aria-label="Type of event" class="h-[36px] rounded-xl border border-line bg-paper px-3 text-sm text-ink"><option value="">All types</option></select>
            <select id="secDays" aria-label="Period" class="h-[36px] rounded-xl border border-line bg-paper px-3 text-sm text-ink"><option value="1">Last 24 hours</option><option value="7" selected>Last 7 days</option><option value="30">Last 30 days</option></select>
            <p id="secToday" class="text-xs text-mute"></p>
        </div>
        <div class="overflow-auto max-h-[380px]"><table class="w-full text-sm whitespace-nowrap"><tbody id="secEvents"></tbody></table></div>
    </x-admin-card>
</div>

<div id="mainTab-scaling" class="hidden space-y-5">
    <div>
        <h1 class="font-display font-semibold text-[26px] sm:text-[32px] leading-tight text-ink">Scaling</h1>
        <p class="text-sm text-mute mt-0.5">How full the system is, and what to do before it slows down.</p>
    </div>
    <x-admin-card title="Load test" subtitle="Opens a public page many times, as visitors would. It uses the real server, so visitors may feel it while it runs.">
        <div class="flex items-center gap-3 flex-wrap">
            <select id="ltPage" aria-label="Page to test" class="h-[40px] rounded-xl border border-line bg-paper px-3 text-sm text-ink">
                <option value="/">Ambons home page</option>
                @if ($ltStore = \App\Models\Store::where('is_demo', true)->value('subdomain'))<option value="/s/{{ $ltStore }}">Demo store website</option>@endif
            </select>
            <select id="ltVisitors" aria-label="Number of visitors" class="h-[40px] rounded-xl border border-line bg-paper px-3 text-sm text-ink">
                <option value="100">100 visitors</option><option value="500">500 visitors</option><option value="1000">1000 visitors</option><option value="4000">4000 visitors</option>
            </select>
            <x-admin-button id="ltStart" variant="primary" class="!min-h-[40px] !px-4 text-sm">Start test</x-admin-button>
            <x-admin-button id="ltStop" class="!min-h-[40px] !px-4 text-sm">Stop</x-admin-button>
        </div>
        <p id="ltStatus" class="text-sm text-ink mt-3" role="status"></p>
        <div id="ltResult" class="grid grid-cols-2 sm:grid-cols-5 gap-3 mt-3"></div>
        <p class="text-xs text-mute mt-3">One computer keeps at most 200 requests open at a time, often fewer. This shows how fast the server answers, not a true crowd from many places.</p>
    </x-admin-card>
    <x-admin-card title="What needs attention"><ul id="hlAdvice" class="grid gap-2 text-sm"></ul></x-admin-card>
    <x-admin-card title="Space"><div id="hlNumbers" class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-3"></div></x-admin-card>
    <x-admin-card title="Records"><div id="hlRows" class="grid grid-cols-2 sm:grid-cols-4 gap-3"></div>
        <div class="mt-3 flex items-center gap-3 flex-wrap"><x-admin-button id="hlClean" variant="primary" class="!min-h-[40px] !px-4 text-sm">Clean old records</x-admin-button><span class="text-xs text-mute">Removes security events over 90 days, old login codes and ended sessions.</span></div>
    </x-admin-card>
    <x-admin-card title="Server setup"><div id="hlSetup" class="grid grid-cols-2 sm:grid-cols-3 gap-3"></div></x-admin-card>
</div>

{{-- Bottom of every admin tab: shown only when there is something new. --}}
<div id="secNote" hidden class="fixed right-3 bottom-[84px] md:bottom-4 z-40 flex items-center gap-1 rounded-full border border-line bg-paper shadow-xl pl-4 pr-1 py-1 text-xs text-ink">
    <button type="button" id="secNoteOpen" class="min-h-[32px] cursor-pointer"></button>
    <button type="button" id="secNoteClose" aria-label="Dismiss security notice" class="w-8 h-8 grid place-items-center rounded-full text-mute cursor-pointer">&times;</button>
</div>
