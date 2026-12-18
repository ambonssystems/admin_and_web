<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Medical Store Website Demo (UP FSDA Ready) | Ambons Systems</title>
  <meta name="description" content="Live Medical Store Website Demo built by Ambons Systems — UP FSDA weekly stock updates, live medicine search, Rx badge, WhatsApp ordering & integrated Store Admin Panel.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://use.hugeicons.com/font/icons.css">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f4f8f9] text-[#13232b] font-body antialiased min-h-screen flex flex-col">

  {{-- Top UP FSDA Weekly Stock Strip --}}
  <div class="bg-[#13232b] text-white text-xs py-2 px-4">
    <div class="max-w-site mx-auto flex items-center justify-between gap-2 flex-wrap">
      <span class="inline-flex items-center gap-1.5 font-medium">
        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
        UP FSDA Weekly Stock Updated · Live Pharmacy Storefront Demo
      </span>
      <div class="flex items-center gap-3">
        <a href="/" class="text-white/80 hover:text-white underline">← Back to Ambons Systems</a>
        <a href="/medical-store/admin" class="inline-flex items-center gap-1 rounded-full bg-emerald-500 hover:bg-emerald-400 text-[#0b1c22] px-3 py-0.5 font-display font-bold transition">
          <i class="hgi-stroke hgi-dashboard-square-01 text-[14px]"></i>Open Store Admin Demo
        </a>
      </div>
    </div>
  </div>

  {{-- Public Medical Store Header --}}
  <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-[#d2e3e7]">
    <div class="max-w-site mx-auto px-5 md:px-8 h-[74px] flex items-center justify-between gap-4">
      <div class="flex items-center gap-3 min-w-0">
        <div class="w-10 h-10 rounded-2xl bg-[#2c7a8c] text-white grid place-items-center shrink-0">
          <i class="hgi-stroke hgi-medicine-02 text-[22px]"></i>
        </div>
        <div class="min-w-0">
          <b class="block font-display font-extrabold text-lg leading-tight text-[#13232b] truncate">Arogya Medical Store</b>
          <span class="block text-xs text-[#526570] truncate">DL No: UP-32-20B/21B-2026 · Lucknow, UP</span>
        </div>
      </div>

      <div class="hidden md:flex items-center gap-2.5">
        <a href="tel:+918884560800" class="inline-flex items-center gap-1.5 min-h-[40px] px-4 rounded-full border border-[#d2e3e7] bg-white hover:border-[#2c7a8c] text-xs font-display font-bold text-[#13232b]">
          <i class="hgi-stroke hgi-call text-[16px] text-[#2c7a8c]"></i>+91 88845 60800
        </a>
        <a href="/medical-store/admin" class="inline-flex items-center gap-1.5 min-h-[40px] px-4 rounded-full bg-[#2c7a8c] hover:opacity-95 text-white text-xs font-display font-bold">
          <i class="hgi-stroke hgi-settings-02 text-[16px]"></i>Store Admin Demo
        </a>
      </div>
    </div>
  </header>

  {{-- Hero + Live Medicine Search --}}
  <section class="bg-white border-b border-[#d2e3e7]">
    <div class="max-w-site mx-auto px-5 md:px-8 py-10 md:py-14 grid grid-cols-1 lg:grid-cols-[1.15fr_0.85fr] gap-8 items-center">
      <div class="space-y-4">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#e9f3f5] text-[#2c7a8c] text-xs font-bold">
          <i class="hgi-stroke hgi-tick-02 text-[15px]"></i>Verified Pharmacy · Live Stock Availability
        </span>
        <h1 class="font-display font-extrabold text-[32px] md:text-[44px] leading-[1.08] tracking-tight text-[#13232b]">
          Check medicine availability &amp; order on WhatsApp in seconds.
        </h1>
        <p class="text-base text-[#526570] max-w-xl leading-relaxed">
          Genuine medicines with batch &amp; expiry transparency, GST tax invoice, and instant pickup or home delivery. Search any medicine or salt name below.
        </p>

        {{-- Live Search Bar --}}
        <div class="flex flex-col sm:flex-row gap-2.5 pt-1 max-w-xl">
          <div class="flex-1 flex items-center gap-2.5 h-[48px] rounded-full border border-[#d2e3e7] bg-[#f4f8f9] px-4 focus-within:border-[#2c7a8c] focus-within:bg-white">
            <i class="hgi-stroke hgi-search-01 text-[18px] text-[#526570]"></i>
            <input id="msSearch" type="search" placeholder="Search medicine or salt (e.g. Dolo, Paracetamol, Azithral)…" class="w-full bg-transparent text-sm text-[#13232b] focus:outline-none">
          </div>
          <a href="https://wa.me/918884560800?text=Namaste!%20I%20want%20to%20order%20medicines%20from%20your%20Medical%20Store%20website." target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2 h-[48px] px-6 rounded-full bg-[#15803d] hover:bg-[#166534] text-white text-sm font-display font-bold shrink-0">
            <i class="hgi-stroke hgi-whatsapp text-[18px]"></i>Order on WhatsApp
          </a>
        </div>
      </div>

      {{-- Store Info & Admin Demo Switcher Card --}}
      <div class="rounded-[26px] border border-[#d2e3e7] bg-[#f4f8f9] p-6 space-y-4">
        <div class="flex items-center justify-between gap-2">
          <b class="font-display font-bold text-base text-[#13232b]">Store Timings &amp; Demo Controls</b>
          <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold">Open Now</span>
        </div>
        <div class="grid grid-cols-2 gap-3 text-xs">
          <div class="rounded-2xl bg-white border border-[#d2e3e7] p-3">
            <span class="block text-[#526570]">Hours</span>
            <b class="text-[#13232b] text-sm">8:00 AM – 10:30 PM</b>
          </div>
          <div class="rounded-2xl bg-white border border-[#d2e3e7] p-3">
            <span class="block text-[#526570]">GST Billing</span>
            <b class="text-[#13232b] text-sm">100% Tax Invoice</b>
          </div>
        </div>
        <div class="rounded-2xl bg-[#13232b] text-white p-4 space-y-2.5">
          <b class="block font-display text-sm">Want to see how the Store Owner manages stock &amp; GST bills?</b>
          <p class="text-xs text-white/75 leading-relaxed">Try the interactive Store Owner POS, GST Billing, Expiry Alerts &amp; Ambons Store Admin Demo.</p>
          <a href="/medical-store/admin" class="inline-flex items-center gap-2 rounded-full bg-[#19d17f] text-[#0b1c22] px-4 py-2 text-xs font-display font-extrabold">
            <i class="hgi-stroke hgi-dashboard-square-01 text-[16px]"></i>Launch Store Admin Panel Demo →
          </a>
        </div>
      </div>
    </div>
  </section>

  {{-- Live Medicine Catalogue --}}
  <main class="flex-1 max-w-site w-full mx-auto px-5 md:px-8 py-10 space-y-6">
    <div class="flex items-center justify-between gap-3 flex-wrap">
      <div>
        <h2 class="font-display font-extrabold text-2xl text-[#13232b]">Live Medicine Stock</h2>
        <p class="text-sm text-[#526570]">Filter by category or search any brand / salt name</p>
      </div>
      <div id="msCats" class="flex items-center gap-1.5 flex-wrap">
        <button type="button" data-ms-cat="All" class="ms-cat-btn min-h-[34px] px-3.5 rounded-full bg-[#2c7a8c] text-white text-xs font-bold cursor-pointer">All</button>
        <button type="button" data-ms-cat="Fever & Pain" class="ms-cat-btn min-h-[34px] px-3.5 rounded-full bg-white border border-[#d2e3e7] text-xs font-bold text-[#526570] cursor-pointer">Fever &amp; Pain</button>
        <button type="button" data-ms-cat="Cold & Allergy" class="ms-cat-btn min-h-[34px] px-3.5 rounded-full bg-white border border-[#d2e3e7] text-xs font-bold text-[#526570] cursor-pointer">Cold &amp; Allergy</button>
        <button type="button" data-ms-cat="Diabetes & BP" class="ms-cat-btn min-h-[34px] px-3.5 rounded-full bg-white border border-[#d2e3e7] text-xs font-bold text-[#526570] cursor-pointer">Diabetes &amp; BP</button>
        <button type="button" data-ms-cat="Vitamins" class="ms-cat-btn min-h-[34px] px-3.5 rounded-full bg-white border border-[#d2e3e7] text-xs font-bold text-[#526570] cursor-pointer">Vitamins</button>
        <button type="button" data-ms-cat="First Aid" class="ms-cat-btn min-h-[34px] px-3.5 rounded-full bg-white border border-[#d2e3e7] text-xs font-bold text-[#526570] cursor-pointer">First Aid</button>
      </div>
    </div>

    <div id="msGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4"></div>
  </main>

  {{-- Footer --}}
  <footer class="bg-[#13232b] text-white/80 py-8 px-5 mt-8">
    <div class="max-w-site mx-auto flex items-center justify-between gap-4 flex-wrap text-xs">
      <span>© 2026 Arogya Medical Store (Demo) · Built by <a href="/" class="text-[#19d17f] font-bold hover:underline">Ambons Systems</a></span>
      <div class="flex items-center gap-4">
        <a href="/medical-store/admin" class="hover:text-white font-semibold">Store Admin Demo</a>
        <a href="/#contact" class="hover:text-white font-semibold">Get This Website for Your Pharmacy →</a>
      </div>
    </div>
  </footer>

  <script>
    (() => {
      const ITEMS = [
        { name: 'Dolo 650 Tablet', salt: 'Paracetamol 650mg', pack: 'Strip of 15 tabs', mrp: 33.76, cat: 'Fever & Pain', rx: false, stock: 'In Stock' },
        { name: 'Crocin Advance 500', salt: 'Paracetamol 500mg', pack: 'Strip of 20 tabs', mrp: 20.50, cat: 'Fever & Pain', rx: false, stock: 'In Stock' },
        { name: 'Combiflam Tablet', salt: 'Ibuprofen + Paracetamol', pack: 'Strip of 20 tabs', mrp: 45.20, cat: 'Fever & Pain', rx: false, stock: 'In Stock' },
        { name: 'Montair LC Tablet', salt: 'Montelukast + Levocetirizine', pack: 'Strip of 15 tabs', mrp: 215.00, cat: 'Cold & Allergy', rx: true, stock: 'In Stock' },
        { name: 'Azithral 500 Tablet', salt: 'Azithromycin 500mg', pack: 'Strip of 5 tabs', mrp: 132.00, cat: 'Cold & Allergy', rx: true, stock: 'In Stock' },
        { name: 'Glycomet-GP 1', salt: 'Glimepiride + Metformin', pack: 'Strip of 15 tabs', mrp: 148.00, cat: 'Diabetes & BP', rx: true, stock: 'In Stock' },
        { name: 'Telma 40 Tablet', salt: 'Telmisartan 40mg', pack: 'Strip of 30 tabs', mrp: 234.00, cat: 'Diabetes & BP', rx: true, stock: 'In Stock' },
        { name: 'Shelcal 500 Tablet', salt: 'Calcium + Vitamin D3', pack: 'Strip of 15 tabs', mrp: 131.00, cat: 'Vitamins', rx: false, stock: 'In Stock' },
        { name: 'Becosules Capsules', salt: 'Vitamin B-Complex + C', pack: 'Strip of 20 caps', mrp: 54.60, cat: 'Vitamins', rx: false, stock: 'In Stock' },
        { name: 'Limcee 500mg', salt: 'Vitamin C Chewable', pack: 'Strip of 15 tabs', mrp: 24.80, cat: 'Vitamins', rx: false, stock: 'In Stock' },
        { name: 'Betadine 10% Ointment', salt: 'Povidone Iodine 10%', pack: 'Tube of 20g', mrp: 124.00, cat: 'First Aid', rx: false, stock: 'In Stock' },
        { name: 'Volini Pain Relief Gel', salt: 'Diclofenac + Methyl Salicylate', pack: 'Tube of 30g', mrp: 145.00, cat: 'First Aid', rx: false, stock: 'In Stock' },
      ];

      let activeCat = 'All';
      const grid = document.getElementById('msGrid');
      const search = document.getElementById('msSearch');

      function render() {
        const q = (search.value || '').trim().toLowerCase();
        const filtered = ITEMS.filter((it) =>
          (activeCat === 'All' || it.cat === activeCat) &&
          (!q || it.name.toLowerCase().includes(q) || it.salt.toLowerCase().includes(q))
        );

        grid.innerHTML = filtered.map((it) => {
          const wa = `https://wa.me/918884560800?text=${encodeURIComponent(`Hi, is ${it.name} (${it.pack}) available?`)}`;
          return `
            <article class="rounded-[22px] border border-[#d2e3e7] bg-white p-4 flex flex-col gap-2.5 shadow-xs">
              <div class="flex items-center justify-between gap-2">
                <span class="px-2.5 py-0.5 rounded-full bg-[#e4f6ec] text-[#0f7a43] text-[11px] font-bold">${it.stock}</span>
                ${it.rx ? '<span class="px-2 py-0.5 rounded-full bg-[#fff1da] text-[#9a5b00] text-[10px] font-bold">Rx Required</span>' : '<span class="text-[11px] text-[#526570]">OTC</span>'}
              </div>
              <div>
                <h3 class="font-display font-bold text-base text-[#13232b]">${it.name}</h3>
                <p class="text-xs text-[#526570]">${it.salt}</p>
                <p class="text-[11px] text-[#526570] mt-0.5">${it.pack}</p>
              </div>
              <div class="mt-auto pt-3 border-t border-[#e9f3f5] flex items-center justify-between gap-2">
                <b class="font-display font-extrabold text-base text-[#13232b]">₹${it.mrp.toFixed(2)}</b>
                <a href="${wa}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-full bg-[#e9f3f5] hover:bg-[#2c7a8c] text-[#2c7a8c] hover:text-white px-3 py-1.5 text-xs font-bold transition">
                  <i class="hgi-stroke hgi-whatsapp text-[14px]"></i>Inquire
                </a>
              </div>
            </article>
          `;
        }).join('') || '<p class="col-span-full py-12 text-center text-sm text-[#526570]">No matching medicines found.</p>';
      }

      search.addEventListener('input', render);
      document.querySelectorAll('[data-ms-cat]').forEach((btn) => {
        btn.addEventListener('click', () => {
          activeCat = btn.dataset.msCat;
          document.querySelectorAll('[data-ms-cat]').forEach((b) => {
            const on = b.dataset.msCat === activeCat;
            b.className = `ms-cat-btn min-h-[34px] px-3.5 rounded-full text-xs font-bold cursor-pointer ${on ? 'bg-[#2c7a8c] text-white' : 'bg-white border border-[#d2e3e7] text-[#526570]'}`;
          });
          render();
        });
      });
      render();
    })();
  </script>
</body>
</html>

