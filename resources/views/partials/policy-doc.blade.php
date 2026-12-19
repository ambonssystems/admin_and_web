{{-- Long-form policy text: title, optional meta line, contents list (from the h2 headings) and the body. $html is already sanitized. --}}
<div class="mx-auto w-full max-w-[1040px]">
  <header class="max-w-[720px] pb-8 mb-10 border-b border-line">
    <h1 class="font-display font-semibold text-[32px] md:text-[42px] leading-[1.15] tracking-tight">{{ $title }}</h1>
    @if (!empty($meta))<p class="mt-3 text-[15px] text-mute">{{ $meta }}</p>@endif
  </header>
  <div class="lg:grid lg:grid-cols-[210px_minmax(0,1fr)] lg:gap-14 items-start">
    <nav id="policyToc" class="policy-toc hidden lg:block sticky top-24" aria-label="On this page" hidden></nav>
    <article id="policyBody" class="policy-doc max-w-[720px]">{!! $html !!}</article>
  </div>
</div>
<script>
(function () {
  var body = document.getElementById('policyBody'), toc = document.getElementById('policyToc');
  if (!body || !toc) return;
  var hs = body.querySelectorAll('h2');
  if (hs.length < 3) { toc.remove(); return; }
  var label = document.createElement('p');
  label.className = 'text-[13px] text-mute mb-2 pl-[0.9rem]';
  label.textContent = 'On this page';
  toc.appendChild(label);
  hs.forEach(function (h, i) {
    h.id = h.id || 'section-' + (i + 1);
    var a = document.createElement('a');
    a.href = '#' + h.id; a.textContent = h.textContent;
    toc.appendChild(a);
  });
  toc.hidden = false;
  var links = toc.querySelectorAll('a');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) { links.forEach(function (l) { l.classList.toggle('on', l.hash === '#' + e.target.id); }); } });
    }, { rootMargin: '-96px 0px -70% 0px' });
    hs.forEach(function (h) { io.observe(h); });
  }
})();
</script>
