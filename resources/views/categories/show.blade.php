@extends('layouts.news')

@php
    $title = $category->name . ' News, Analysis & Reports';
    $metaDescription = $category->description ?: ('Explore the latest ' . $category->name . ' news headlines, investigative coverage, and updates on Kisii TV.');
    $canonicalUrl = route('categories.show', $category->slug);
    $metaKeywords = $category->name . ', ' . $category->name . ' news, Kisii TV, Amandegere Y’omogusii, Kenya ' . $category->name;
@endphp

@push('schema')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@type": "BreadcrumbList",
    "itemListElement": [
        {
            "@type": "ListItem",
            "position": 1,
            "name": "Home",
            "item": "{{ route('home') }}"
        },
        {
            "@type": "ListItem",
            "position": 2,
            "name": "{{ addslashes($category->name) }}",
            "item": "{{ route('categories.show', $category->slug) }}"
        }
    ]
}
</script>
@endpush

@section('content')
<div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-6">

    <!-- Minimalist Al Jazeera Section Masthead -->
    <div class="pt-4 pb-6 mb-8 border-t-4 border-[#141414] border-b border-neutral-200">
        <div class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-neutral-500 mb-2">
            <a href="{{ route('home') }}" class="hover:text-[#141414] transition">Home</a>
            <span>/</span>
            <span class="text-[#b45309]">Section Wire</span>
        </div>
        <h1 class="text-3xl sm:text-5xl font-extrabold font-headline tracking-tight text-[#141414]">
            {{ $category->name }}
        </h1>
        @if($category->description)
            <p class="text-xs sm:text-sm text-neutral-600 mt-2.5 max-w-3xl leading-relaxed">
                {{ $category->description }}
            </p>
        @endif

        @if($subcategories->isNotEmpty())
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pt-4 mt-4 border-t border-neutral-100">
                <span class="text-[10px] font-bold uppercase text-neutral-400 tracking-wider shrink-0">Topics:</span>
                @foreach($subcategories as $sub)
                    <a href="{{ route('categories.show', $sub->slug) }}"
                       class="text-xs font-semibold bg-[#f7f7f7] border border-neutral-300 hover:bg-[#141414] hover:text-white hover:border-[#141414] text-neutral-800 px-3 py-1 whitespace-nowrap shrink-0 transition">
                        {{ $sub->name }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Main Content & Sidebar Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10">

        <!-- Articles Hero + 2-Column Grid (8 cols) -->
        <div class="lg:col-span-8 space-y-7">
            @if($articles->isNotEmpty())
                @php $leadCatStory = $articles->first(); @endphp
                <x-article-card :article="$leadCatStory" variant="category-hero" />

                <div class="grid grid-cols-2 gap-4 sm:gap-6">
                    @foreach($articles->skip(1) as $art)
                        <x-article-card :article="$art" variant="standard" />
                    @endforeach
                </div>

                <div class="pt-5 border-t border-neutral-200">
                    {{ $articles->links() }}
                </div>
            @else
                <div class="p-12 text-center bg-[#f7f7f7] border border-neutral-200">
                    <h3 class="text-lg font-bold text-[#141414] font-headline">No Published Articles Yet</h3>
                    <p class="text-xs text-neutral-500 mt-1">Check back soon as our newsroom files stories for {{ $category->name }}.</p>
                    <a href="{{ route('home') }}" class="inline-block mt-4 px-5 py-2.5 bg-[#141414] hover:bg-[#0151d6] text-white hover:text-white text-xs font-bold uppercase tracking-wider transition">
                        Return to Homepage
                    </a>
                </div>
            @endif
        </div>

        <!-- Sidebar Rail (4 cols) -->
        <aside class="lg:col-span-4 space-y-8 lg:border-l lg:border-neutral-200 lg:pl-8">
            <div class="w-full bg-[#f7f7f7] border border-neutral-200 p-2.5 text-center">
                <span class="text-[9px] font-bold uppercase tracking-widest text-neutral-400 block mb-1.5">Sponsored Content</span>
                @if($adsenseSidebarUnit = \App\Models\SiteSetting::renderAdsenseUnit('adsense_sidebar_code'))
                    <div class="w-full min-h-[250px] flex items-center justify-center overflow-hidden">
                        {!! $adsenseSidebarUnit !!}
                    </div>
                @elseif(isset($sidebarAd) && $sidebarAd)
                    <a href="{{ $sidebarAd->target_url }}" target="_blank" rel="noopener" class="block overflow-hidden group">
                        <img src="{{ $sidebarAd->image_path }}" alt="{{ $sidebarAd->title }}" class="w-full h-auto object-cover group-hover:opacity-95 transition">
                    </a>
                @else
                    <div class="w-full h-56 bg-[#141414] text-white p-5 flex flex-col justify-between text-left border-t-2 border-[#0151d6]">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-[#4d94ff]">Kisii TV Commercial</span>
                            <h4 class="text-sm font-bold mt-1.5 font-headline">Target 500,000+ Regional Readers</h4>
                        </div>
                        <a href="{{ route('login') }}" class="py-2 px-3 bg-white hover:bg-[#0151d6] text-[#141414] hover:text-white text-center text-xs font-bold uppercase tracking-wider transition">
                            Reserve Slot
                        </a>
                    </div>
                @endif
            </div>

            <div>
                <div class="flex items-center justify-between pt-2 pb-2.5 mb-4 border-t-2 border-[#0151d6] border-b border-neutral-200">
                    <h3 class="text-sm font-extrabold uppercase tracking-wider text-[#141414] font-headline">
                        Trending Across Network
                    </h3>
                    <span class="text-[10px] font-bold text-[#b45309] uppercase tracking-wider">Top Reads</span>
                </div>

                <div class="divide-y divide-neutral-200">
                    @foreach($mostRead as $index => $item)
                        <div class="flex items-start gap-3 py-3 first:pt-0 last:pb-0 group">
                            <span class="text-2xl font-extrabold text-neutral-300 group-hover:text-[#0151d6] transition shrink-0 font-headline leading-none pt-0.5">
                                {{ sprintf('%02d', $index + 1) }}
                            </span>
                            <div class="grow min-w-0">
                                <a href="{{ route('categories.show', $item->category->slug) }}" class="text-[10px] font-bold uppercase tracking-wider text-neutral-500 hover:text-[#141414]">
                                    {{ $item->category->name }}
                                </a>
                                <h4 class="text-xs sm:text-sm font-bold text-[#141414] leading-snug font-headline line-clamp-2 mt-0.5">
                                    <a href="{{ route('articles.show', $item->slug) }}" class="group-hover:underline decoration-2 underline-offset-4 decoration-[#0151d6]">
                                        {{ $item->title }}
                                    </a>
                                </h4>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </aside>

    </div>

</div>
@endsection
