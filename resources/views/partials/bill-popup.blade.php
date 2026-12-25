{{-- A bill opens here: a[data-bill] is the link, $open an address to show at once (the bill just saved). --}}
<x-modal id="billModal" title="Bill" :footer="false">
    <x-slot:actions>
        <select id="billPaper" aria-label="Paper" class="h-9 min-w-[150px] rounded-xl border border-line bg-lav/40 px-2 text-sm text-ink"></select>
        <button type="button" id="billPrint" class="btn btn-sm bg-blue text-blueink">Print or save PDF</button>
    </x-slot:actions>
    <iframe id="billFrame" title="Bill" class="w-full h-[64dvh] border-0 bg-paper"></iframe>
</x-modal>
<script>
(function () {
    var box = document.getElementById('billModal'), frame = document.getElementById('billFrame');
    var paper = document.getElementById('billPaper');
    function show(url) { frame.src = url; box.showModal(); }
    // the bill page owns the paper sizes and the printing; the header only drives it
    frame.addEventListener('load', function () {
        var inner = frame.contentDocument && frame.contentDocument.getElementById('paper');
        if (!inner) return;
        paper.innerHTML = inner.innerHTML; paper.value = inner.value;
    });
    paper.addEventListener('change', function () {
        var inner = frame.contentDocument.getElementById('paper');
        inner.value = paper.value; inner.dispatchEvent(new Event('change'));
    });
    document.getElementById('billPrint').addEventListener('click', function () { frame.contentWindow.print(); });
    document.addEventListener('click', function (e) {
        var a = e.target.closest('a[data-bill]');
        if (!a || e.ctrlKey || e.metaKey) return;
        e.preventDefault(); show(a.href);
    });
    @if (!empty($open)) show(@json($open)); @endif
})();
</script>
