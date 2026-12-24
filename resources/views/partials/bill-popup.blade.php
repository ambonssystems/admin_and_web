{{-- A bill opens here: a[data-bill] is the link, $open an address to show at once (the bill just saved). --}}
<x-modal id="billModal" title="Bill" :footer="false">
    <iframe id="billFrame" title="Bill" class="w-full h-[70dvh] border-0 bg-paper"></iframe>
</x-modal>
<script>
(function () {
    var box = document.getElementById('billModal'), frame = document.getElementById('billFrame');
    function show(url) { frame.src = url; box.showModal(); }
    document.addEventListener('click', function (e) {
        var a = e.target.closest('a[data-bill]');
        if (!a || e.ctrlKey || e.metaKey) return;
        e.preventDefault(); show(a.href);
    });
    @if (!empty($open)) show(@json($open)); @endif
})();
</script>
