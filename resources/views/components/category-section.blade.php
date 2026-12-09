@props([
    'id' => null,
    'title',
    'subtitle' => null,
    'slug',
    'linkLabel' => 'View All',
    'articles',
    'accent' => 'blue',
])

@php
    $accentBorder = $accent === 'red' ? 'border-[#d9252a]' : 'border-[#141414]';
    $heroArticle = $articles->first();
    $gridArticles = $articles->skip(1);
@endphp

@if($articles->isNotEmpty())
    <section @if($id) id="{{ $id }}" @endif class="py-8 border-b border-neutral-200">
        <!-- Minimalist Al Jazeera Section Rule Header -->
        <div class="flex items-baseline justify-between gap-4 pt-3 pb-4 border-t-2 {{ $accentBorder }}">
            <div class="flex items-baseline gap-3 min-w-0">
                <h2 class="text-lg sm:text-2xl font-extrabold tracking-tight text-[#141414] font-headline truncate">
                    {{ $title }}
                </h2>
                @if($subtitle)
                    <span class="text-xs text-neutral-500 hidden lg:inline truncate">{{ $subtitle }}</span>
                @endif
            </div>
            <a href="{{ route('categories.show', $slug) }}"
                class="text-xs font-bold uppercase tracking-wider text-[#141414] hover:text-[#b45309] shrink-0 whitespace-nowrap transition">
                {{ $linkLabel }} &rarr;
            </a>
        </div>

        <div class="space-y-6">
            @if($heroArticle)
                <x-article-card :article="$heroArticle" variant="category-hero" />
            @endif

            @if($gridArticles->isNotEmpty())
                <div class="grid grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
                    @foreach($gridArticles as $article)
                        <x-article-card :article="$article" variant="standard" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endif
