{{-- PLANS: plans and what each one includes --}}
<div id="mainTab-plans" class="hidden space-y-5">
    <div>
        <h1 class="font-display font-semibold text-[26px] sm:text-[32px] leading-tight text-ink">Plans</h1>
        <p class="text-sm text-mute mt-0.5">Plans and what each plan includes.</p>
    </div>

    <x-admin-card title="Plans" subtitle="Price, stores and on / off for each plan.">
        <x-slot:header><x-admin-button id="plNew" variant="primary" class="!min-h-[34px] !px-3 text-xs">Add plan</x-admin-button></x-slot:header>
        <div id="plList" class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-3"></div>
        <button type="button" id="plOld" hidden class="mt-3 text-xs text-bluetext hover:underline cursor-pointer"></button>
    </x-admin-card>

    <x-admin-card title="Features by plan" subtitle="Tick to include a feature in a plan. For limits, an empty box means unlimited. Changes save at once.">
        <x-slot:header><x-admin-button id="ftNew" variant="primary" class="!min-h-[34px] !px-3 text-xs">Add feature</x-admin-button></x-slot:header>
        <div id="plGrid" class="overflow-x-auto"></div>
    </x-admin-card>

    <x-admin-card title="Payments to check" subtitle="Find the UTR in your bank or UPI app, check the amount, then approve. A screenshot alone proves nothing.">
        <div id="payList" class="overflow-x-auto"></div>
    </x-admin-card>

    <div>
    <x-admin-card title="Payment details" subtitle="Your UPI ID and QR, shown to stores when they buy a plan or a theme.">
            <x-slot:header><x-admin-button id="paySave" variant="primary" icon="tick-02" class="!min-h-[34px] !px-3 text-xs">Save</x-admin-button></x-slot:header>
            <div class="grid gap-3">
                <label class="grid gap-1 text-xs font-medium text-mute"><span>UPI ID</span><input id="payUpi" maxlength="80" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
                <label class="grid gap-1 text-xs font-medium text-mute"><span>Payment note</span><textarea id="payNote" rows="3" maxlength="600" class="rounded-xl border border-line bg-paper px-3 py-2 text-sm text-ink focus:border-blue focus:outline-none w-full"></textarea></label>
                <div class="flex items-center gap-3 rounded-2xl border border-line p-3">
                    <img id="payQrImg" alt="" hidden class="w-16 h-16 object-contain rounded-lg border border-line bg-paper">
                    <span id="payQrNone" class="w-16 h-16 rounded-lg border border-dashed border-line grid place-items-center text-[11px] text-mute text-center">No QR</span>
                    <div class="min-w-0 flex-1 text-xs text-mute">Payment QR image (PNG, JPG or WebP, max 1 MB).</div>
                    <input id="payQrFile" type="file" accept="image/png,image/jpeg,image/webp" hidden>
                    <x-admin-button id="payQrBtn" icon="image-upload" class="!min-h-[34px] !px-3 text-xs">Upload</x-admin-button>
                    <x-admin-button id="payQrRm" icon="delete-02" title="Remove" aria-label="Remove" class="!min-h-[36px] !px-3" />
                </div>
            </div>
        </x-admin-card>
    </div>

    <dialog id="ftModal" class="w-[min(560px,94vw)] rounded-[24px] border border-line bg-paper p-6 shadow-2xl">
        <div class="flex items-center justify-between gap-3 mb-4">
            <h3 class="font-display font-semibold text-lg text-ink">Add feature</h3>
            <button type="button" data-ft-close aria-label="Close" class="w-9 h-9 rounded-full border border-line bg-paper hover:border-blue grid place-items-center cursor-pointer"><i class="hgi-stroke hgi-cancel-01"></i></button>
        </div>
        <form id="ftForm" class="grid sm:grid-cols-2 gap-3">
                <div id="ftErr" class="hidden sm:col-span-2 text-sm text-danger bg-danger/10 rounded-xl px-3 py-2"></div>
                <label class="grid gap-1 text-xs font-medium text-mute"><span>Name</span><input name="name" required maxlength="120" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
                <label class="grid gap-1 text-xs font-medium text-mute"><span>Group</span><input name="grp" maxlength="40" list="ftGroups" placeholder="Website, Stock..." class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"><datalist id="ftGroups"></datalist></label>
                <label class="grid gap-1 text-xs font-medium text-mute"><span>Key (a-z, 0-9, _)</span><input name="key" maxlength="60" placeholder="auto from name" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
                <label class="grid gap-1 text-xs font-medium text-mute"><span>Type</span><select name="type" data-ui-select class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"><option value="bool">On / off</option><option value="limit">Limit (a number)</option></select></label>
                <label class="grid gap-1 text-xs font-medium text-mute"><span>Unit (for limits)</span><input name="unit" maxlength="30" placeholder="products" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
                <label class="grid gap-1 text-xs font-medium text-mute sm:col-span-2"><span>Description</span><input name="description" maxlength="300" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
                <div class="sm:col-span-2 flex justify-end"><x-admin-button id="ftAdd" variant="primary" class="!min-h-[36px] !px-4 text-xs">Add feature</x-admin-button></div>
            </form>
    </dialog>

    {{-- plan editor / viewer --}}
    <dialog id="plModal" class="w-[min(560px,95vw)] max-h-[92vh] rounded-[28px] border border-line bg-paper p-0 shadow-2xl overflow-hidden">
        <div class="px-6 py-4 bg-lav/35 border-b border-line flex items-center justify-between gap-3">
            <h3 id="plTitle" class="font-display font-semibold text-lg text-ink">Plan</h3>
            <button type="button" data-pl-close class="w-9 h-9 rounded-full border border-line bg-paper hover:border-blue grid place-items-center cursor-pointer text-sm"><i class="hgi-stroke hgi-cancel-01"></i></button>
        </div>
        <div class="p-6 overflow-y-auto max-h-[calc(92vh-140px)]">
            <div id="plErr" class="hidden mb-4 text-sm text-danger bg-danger/10 rounded-xl px-3 py-2"></div>
            <form id="plForm" class="grid gap-5" novalidate>
                <p class="text-sm text-mute">Fill in the name and price, then press Save plan. After that, tick what the plan includes in "Features by plan".</p>
                <div class="grid sm:grid-cols-2 gap-4">
                    <label class="grid gap-1 text-xs font-medium text-mute sm:col-span-2"><span>Plan name</span><input name="name" maxlength="120" placeholder="Basic" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
                    <label class="flex items-center gap-2 cursor-pointer text-sm text-ink sm:col-span-2"><input type="checkbox" name="is_trial" class="w-4 h-4 accent-blue"><span>This is a free trial</span></label>
                    <label data-pl-paid class="grid gap-1 text-xs font-medium text-mute"><span>Price (₹)</span><input name="price" type="number" min="0" step="0.01" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
                    <label data-pl-paid class="grid gap-1 text-xs font-medium text-mute"><span>Charged every</span><select name="billing" data-ui-select class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"><option value="yearly">Year</option><option value="monthly">Month</option></select></label>
                    <label data-pl-trial class="grid gap-1 text-xs font-medium text-mute sm:col-span-2"><span>How long is the trial?</span><span class="grid grid-cols-3 gap-2"><input name="trial_weeks" type="number" min="0" max="52" placeholder="Weeks" aria-label="Trial weeks" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"><input name="trial_days" type="number" min="0" max="30" placeholder="Days" aria-label="Trial days" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"><input name="trial_hours" type="number" min="0" max="23" placeholder="Hours" aria-label="Trial hours" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></span></label>
                    <label class="flex items-center gap-2 cursor-pointer text-sm text-ink sm:col-span-2"><input type="checkbox" name="is_active" class="w-4 h-4 accent-blue"><span>Stores can choose this plan</span></label>
                </div>
                <details class="rounded-2xl border border-line px-4 py-3">
                    <summary class="cursor-pointer text-sm text-ink">More settings (not needed for most plans)</summary>
                    <div class="grid sm:grid-cols-2 gap-4 pt-4">
                        <label class="grid gap-1 text-xs font-medium text-mute"><span>One-time setup fee (₹)</span><input name="setup_fee" type="number" min="0" step="0.01" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
                        <label class="grid gap-1 text-xs font-medium text-mute"><span>Label on the plan</span><input name="badge" maxlength="40" placeholder="Most popular" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
                        <label class="grid gap-1 text-xs font-medium text-mute"><span>Warn the store this long before it ends</span><span class="grid grid-cols-2 gap-2"><input name="notice_d" type="number" min="0" max="366" placeholder="Days" aria-label="Notice days" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"><input name="notice_h" type="number" min="0" max="23" placeholder="Hours" aria-label="Notice hours" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></span></label>
                        <label class="grid gap-1 text-xs font-medium text-mute"><span>Plan level (bigger plan, bigger number)</span><input name="level" type="number" min="0" max="9" placeholder="0" aria-label="Plan level" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
                        <label class="grid gap-1 text-xs font-medium text-mute"><span>Position in the list</span><input name="sort_order" type="number" min="0" max="999" placeholder="1" aria-label="Position in the list" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
                        <label class="grid gap-1 text-xs font-medium text-mute"><span>Product</span><select name="product" data-ui-select class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"><option value="medical-store">Medical store</option></select></label>
                        <label class="flex items-center gap-2 cursor-pointer text-sm text-ink sm:col-span-2"><input type="checkbox" name="contact_only" class="w-4 h-4 accent-blue"><span>No price, show "Contact our team"</span></label>
                    </div>
                </details>
            </form>
        </div>
        <div class="px-6 py-4 border-t border-line flex justify-between gap-3 flex-wrap"><div class="flex gap-2" id="plMore">
            <x-admin-button id="plDup" class="!min-h-[38px] !px-4 text-sm">Duplicate</x-admin-button>
            <x-admin-button id="plDel" variant="danger" icon="delete-02" title="Delete plan" aria-label="Delete plan" class="!min-h-[38px] !px-3" />
        </div><div class="card-actions ml-auto">
            <x-admin-button id="plCancel" class="!min-h-[38px] !px-4 text-sm">Close</x-admin-button>
            <x-admin-button id="plSave" variant="primary" class="!min-h-[38px] !px-4 text-sm">Save plan</x-admin-button>
        </div></div>
    </dialog>
</div>

    {{-- confirm / note dialog --}}
    <dialog id="plUser" class="w-[min(520px,94vw)] rounded-[24px] border border-line bg-paper p-0 shadow-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-line flex items-center justify-between gap-3">
            <h3 class="font-display font-semibold text-lg text-ink">User details</h3>
            <button type="button" data-pu-close class="w-9 h-9 rounded-full border border-line bg-paper hover:border-blue grid place-items-center cursor-pointer"><i class="hgi-stroke hgi-cancel-01"></i></button>
        </div>
        <dl id="plUserBody" class="p-6 grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm"></dl>
    </dialog>
    <dialog id="plConfirm" class="w-[min(440px,94vw)] rounded-[24px] border border-line bg-paper p-6 shadow-2xl">
        <h3 id="plcTitle" class="font-display font-semibold text-lg text-ink">Are you sure?</h3>
        <p id="plcText" class="text-sm text-mute mt-1 whitespace-pre-line"></p>
        <textarea id="plcNote" rows="3" hidden placeholder="Note for the store (optional)" class="mt-3 rounded-xl border border-line bg-paper px-3 py-2 text-sm text-ink focus:border-blue focus:outline-none w-full"></textarea>
        <div class="card-actions mt-5">
            <x-admin-button id="plcNo" class="!min-h-[38px] !px-4 text-sm">Cancel</x-admin-button>
            <x-admin-button id="plcYes" variant="primary" class="!min-h-[38px] !px-4 text-sm">Confirm</x-admin-button>
        </div>
    </dialog>
