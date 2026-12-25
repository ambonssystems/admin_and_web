{{-- WEBSITE BUILDER: store website themes --}}
<div id="mainTab-builder" class="hidden space-y-5">
    <div>
        <h1 class="font-display font-semibold text-[26px] sm:text-[32px] leading-tight text-ink">Website Builder</h1>
        <p class="text-sm text-mute mt-0.5">Designs stores can use. Turn on Free to give a design to every store.</p>
    </div>
    <x-admin-card title="Upload a theme" subtitle="A zip with index.html at its root. A thumbnail.jpg in it is shown as the picture.">
        <form id="wbForm" class="grid sm:grid-cols-[minmax(0,1fr)_auto_160px_minmax(0,1fr)_auto] gap-3 items-end" novalidate>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Name</span><input name="name" maxlength="80" required class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label class="flex items-center gap-2 min-h-[42px] text-sm text-ink cursor-pointer"><input name="is_free" type="checkbox" value="1" role="switch" class="w-4 h-4 accent-blue">Free</label>
            <label data-price-box class="grid gap-1 text-xs font-medium text-mute"><span>Price (₹)</span><input name="price" type="number" min="0" step="0.01" value="0" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Zip file</span><input name="zip" type="file" accept=".zip" required class="h-[42px] rounded-xl border border-line bg-paper px-3 pt-2 text-xs text-ink w-full"></label>
            <x-admin-button id="wbUpload" variant="primary" class="!min-h-[42px] !px-4 text-sm">Upload</x-admin-button>
        </form>
        <p id="wbErr" role="alert" class="hidden mt-3 text-sm text-danger bg-danger/10 rounded-xl px-3 py-2"></p>
        <p class="mt-3 text-xs text-mute">Write &#123;&#123;store_name&#125;&#125;, &#123;&#123;city&#125;&#125;, &#123;&#123;phone&#125;&#125;, &#123;&#123;address&#125;&#125;, &#123;&#123;licence_no&#125;&#125;, &#123;&#123;pharmacist_name&#125;&#125;, &#123;&#123;photo&#125;&#125; or &#123;&#123;logo&#125;&#125; in index.html and each store sees its own details.</p>
    </x-admin-card>
    <x-admin-card title="Themes">
        <div id="wbList" class="grid sm:grid-cols-2 xl:grid-cols-4 gap-3"></div>
    </x-admin-card>
    <x-admin-card title="Who uses which theme">
        <div id="wbUsage" class="overflow-x-auto"></div>
    </x-admin-card>
    <x-admin-card title="Digital store" subtitle="Zip files of our projects, shown on the website. Visitors see the real download count only.">
        <form id="dlForm" class="grid sm:grid-cols-[1fr_1.4fr_120px_1fr_auto] gap-3 items-end" novalidate>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Title</span><input name="title" maxlength="120" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Short description</span><input name="description" maxlength="300" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Price (₹), 0 = free</span><input name="price" type="number" min="0" value="0" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full"></label>
            <label class="grid gap-1 text-xs font-medium text-mute"><span>Zip file</span><input name="zip" type="file" accept=".zip" class="h-[42px] rounded-xl border border-line bg-paper px-3 text-sm text-ink focus:border-blue focus:outline-none w-full py-2"></label>
            <x-admin-button id="dlUpload" variant="primary" class="!min-h-[42px] !px-4 text-sm">Upload</x-admin-button>
        </form>
        <div id="dlList" class="mt-4 overflow-x-auto"></div>
    </x-admin-card>
</div>
