{{-- Our products: a card for each design (its own page). Admin > Website Builder turns a design off. --}}
@php $products = \App\Services\Products::all(); @endphp
@if ($products->isNotEmpty())
<section id="products" class="border-t border-line py-16 md:py-24">
  <div class="max-w-site mx-auto px-5 md:px-8">
    <h2 class="font-display font-semibold text-[34px] md:text-[44px] leading-[1.05] tracking-[-0.02em]">Our products</h2>
    <p class="mt-4 text-[17px] text-mute max-w-[34rem]">Medical store websites, ready to use. Open one to see what it does.</p>
    <ul class="mt-10 grid md:grid-cols-3 gap-6">
      @foreach ($products as $p)
        <li class="flex">
          <a href="{{ route('products.show', $p['slug']) }}" class="group flex flex-col w-full rounded-[28px] border border-line bg-lav p-4 hover:border-blue">
            <img src="{{ $p['image'] }}" alt="" loading="lazy" class="w-full aspect-[16/10] object-cover object-top rounded-[18px] border border-line">
            <span class="flex flex-col flex-1 gap-3 px-2 pt-5 pb-2">
              <span class="font-display font-semibold text-[20px] leading-tight">{{ $p['name'] }}</span>
              <span class="text-[15px] leading-snug text-mute">{{ $p['text'] }}</span>
              <span class="btn btn-sm mt-auto self-start bg-blue text-blueink group-hover:bg-ink group-hover:text-paper">View details</span>
            </span>
          </a>
        </li>
      @endforeach
    </ul>
  </div>
</section>
@endif
