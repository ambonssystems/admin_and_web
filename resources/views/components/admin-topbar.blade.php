@props(['logo' => null])
{{-- Global admin top bar: one copy, shown above every admin tab (Ambons, Marketing, Partners, ...). --}}
<div id="admTopbar" class="flex justify-end">
    <div class="flex items-center gap-2">
        {{-- 1:1 Small Square Icon Button: DB Update Check & Last Git Update --}}
        <button type="button" data-open-modal="sysUpdateModal" title="DB Update Check & Last Git Update" class="relative w-10 h-10 aspect-square rounded-xl border border-line bg-paper hover:border-blue text-ink grid place-items-center cursor-pointer shrink-0">
            <x-icon name="database-01" size="text-[18px]" class="text-bluetext" />
            <span class="sys-db-dot absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-success"></span>
        </button>
        {{-- 1:1 Small Square Icon Button: Live Artisan Terminal (controlled from Business Settings) --}}
        <button type="button" data-open-modal="sysTerminalModal" title="Live Artisan Terminal" class="sys-terminal-btn w-10 h-10 aspect-square rounded-xl bg-night hover:bg-blue text-blueink grid place-items-center cursor-pointer shrink-0">
            <x-icon name="command-line" size="text-[18px]" />
        </button>
        <button type="button" id="admThemeDesk" aria-label="Toggle theme" class="hidden md:grid w-10 h-10 aspect-square rounded-xl border border-line bg-paper text-ink place-items-center hover:border-blue cursor-pointer">
            <x-icon name="moon-02" size="text-[18px]" />
        </button>
        <x-admin-button href="/" target="_blank" rel="noopener" variant="primary" icon="globe-02">
            Open Live Site
        </x-admin-button>
        <div class="hidden md:block"><x-admin-menu :logo="$logo" /></div>
    </div>
</div>
