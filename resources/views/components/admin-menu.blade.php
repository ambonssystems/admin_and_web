@props(['logo' => null])
{{-- Square logo button with the admin's own menu. --}}
<details data-adm-menu class="relative shrink-0">
    <summary aria-label="Admin menu" title="Admin menu" class="list-none [&::-webkit-details-marker]:hidden w-10 h-10 rounded-xl border border-line bg-paper hover:border-blue grid place-items-center overflow-hidden cursor-pointer">
        @if ($logo)
            <img src="{{ $logo }}" alt="" class="w-6 h-6 object-contain">
        @else
            <x-icon name="user-group" size="text-[18px]" />
        @endif
    </summary>
    <div class="absolute right-0 top-12 z-50 w-44 rounded-2xl border border-line bg-paper p-1.5 shadow-lg grid gap-1">
        <button type="button" data-open-modal="adminProfileModal" class="flex items-center gap-2.5 min-h-[40px] px-3 rounded-xl text-sm text-ink hover:bg-lav text-left cursor-pointer"><x-icon name="user-group" size="text-[16px]" /><span>Edit profile</span></button>
        <button type="button" data-open-modal="adminProfileModal" data-adm-settings class="flex items-center gap-2.5 min-h-[40px] px-3 rounded-xl text-sm text-ink hover:bg-lav text-left cursor-pointer"><x-icon name="settings-01" size="text-[16px]" /><span>Settings</span></button>
        <button type="button" data-adm-logout class="flex items-center gap-2.5 min-h-[40px] px-3 rounded-xl text-sm text-danger hover:bg-danger/10 text-left cursor-pointer"><x-icon name="logout-01" size="text-[16px]" /><span>Log out</span></button>
    </div>
</details>
