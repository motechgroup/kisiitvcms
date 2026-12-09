@props([
    'article',
    'variant' => 'standard',
    'showImage' => true,
    'showSummary' => true,
])

@php
    $categoryName = $article->category->name ?? 'News';
    $categorySlug = $article->category->slug ?? 'news';
    $authorName = $article->author->name ?? 'News Desk';
    $timeAgo = $article->published_at ? $article->published_at->diffForHumans() : 'Just now';
    $imageUrl = $article->featured_image ?: 'https://images.unsplash.com/photo-1585829365295-ab7cd400c167?auto=format&fit=crop&w=800&q=80';
    $articleUrl = route('articles.show', $article->slug);
    $categoryUrl = route('categories.show', $categorySlug);
@endphp

@if($variant === 'lead')
    <article class="group relative flex flex-col bg-white">
        @if($showImage)
            <div class="relative w-full aspect-[16/9] overflow-hidden bg-neutral-900 mb-4">
                <a href="{{ $articleUrl }}" class="block w-full h-full">
                    <img src="{{ $imageUrl }}" alt="{{ $article->title }}" class="w-full h-full object-cover transition duration-500 group-hover:scale-[1.03]">
                </a>
                @if($article->is_breaking)
                    <span class="absolute top-3 left-3 bg-[#d9252a] text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1">
                        Breaking
                    </span>
                @endif
                @if($article->article_type === 'video' || $article->video_url)
                    <div class="absolute bottom-3 right-3 bg-[#141414]/90 text-[#fa9000] p-2.5 flex items-center justify-center">
                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                    </div>
                @endif
            </div>
        @endif

        <div class="space-y-2">
            <div class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider">
                <a href="{{ $categoryUrl }}" class="text-[#b45309] hover:text-[#141414] transition">{{ $categoryName }}</a>
                <span class="text-neutral-300">&middot;</span>
                <span class="text-neutral-500 font-medium normal-case">{{ $timeAgo }}</span>
            </div>

            <h1 class="text-2xl sm:text-3xl lg:text-[34px] font-extrabold tracking-tight text-[#141414] leading-[1.15] font-headline">
                <a href="{{ $articleUrl }}" class="group-hover:underline decoration-2 underline-offset-4 decoration-[#fa9000]">
                    {{ $article->title }}
                </a>
            </h1>

            @if($showSummary && $article->summary)
                <p class="text-sm sm:text-[15px] text-neutral-600 leading-relaxed pt-1">
                    {{ $article->summary }}
                </p>
            @endif

            <div class="flex items-center gap-2 text-xs text-neutral-500 pt-2">
                <span class="font-semibold text-neutral-800">By {{ $authorName }}</span>
                <span>&middot;</span>
                <span>{{ $article->reading_time_minutes ?? 3 }} min read</span>
            </div>
        </div>
    </article>

@elseif($variant === 'featured')
    <article class="group flex flex-col bg-white">
        @if($showImage)
            <div class="relative w-full aspect-[16/10] overflow-hidden bg-neutral-900 mb-3">
                <a href="{{ $articleUrl }}" class="block w-full h-full">
                    <img src="{{ $imageUrl }}" alt="{{ $article->title }}" class="w-full h-full object-cover transition duration-500 group-hover:scale-[1.03]">
                </a>
                @if($article->is_breaking)
                    <span class="absolute top-2.5 left-2.5 bg-[#d9252a] text-white text-[10px] font-bold uppercase tracking-wider px-2 py-0.5">
                        Breaking
                    </span>
                @endif
            </div>
        @endif

        <div class="space-y-1.5 grow flex flex-col justify-between">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 mb-1">
                    <a href="{{ $categoryUrl }}" class="hover:text-[#141414] transition">{{ $categoryName }}</a>
                </div>
                <h2 class="text-lg sm:text-xl font-bold tracking-tight text-[#141414] leading-snug font-headline">
                    <a href="{{ $articleUrl }}" class="group-hover:underline decoration-2 underline-offset-4 decoration-[#fa9000]">
                        {{ $article->title }}
                    </a>
                </h2>
                @if($showSummary && $article->summary)
                    <p class="text-xs text-neutral-600 line-clamp-2 mt-1.5 leading-relaxed">
                        {{ $article->summary }}
                    </p>
                @endif
            </div>

            <div class="text-[11px] text-neutral-500 pt-2 flex items-center justify-between">
                <span>By {{ $authorName }}</span>
                <span>{{ $timeAgo }}</span>
            </div>
        </div>
    </article>

@elseif($variant === 'horizontal')
    <article class="group flex items-start gap-3.5 py-3.5 border-b border-neutral-200 last:border-b-0">
        @if($showImage)
            <a href="{{ $articleUrl }}" class="relative w-24 sm:w-28 aspect-[16/10] shrink-0 overflow-hidden bg-neutral-900 block">
                <img src="{{ $imageUrl }}" alt="{{ $article->title }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-[1.04] transition duration-300">
            </a>
        @endif

        <div class="grow min-w-0">
            <div class="text-[10px] font-bold uppercase tracking-wider text-neutral-500 mb-0.5">
                <a href="{{ $categoryUrl }}" class="hover:text-[#141414] transition">{{ $categoryName }}</a>
            </div>
            <h3 class="text-xs sm:text-sm font-bold text-[#141414] leading-snug font-headline line-clamp-2">
                <a href="{{ $articleUrl }}" class="group-hover:underline decoration-2 underline-offset-4 decoration-[#fa9000]">
                    {{ $article->title }}
                </a>
            </h3>
            <div class="text-[11px] text-neutral-500 mt-1 flex items-center gap-1.5">
                <span>{{ $timeAgo }}</span>
                <span>&middot;</span>
                <span>{{ $article->reading_time_minutes ?? 2 }}m</span>
            </div>
        </div>
    </article>

@elseif($variant === 'text-only')
    <article class="group py-3 border-b border-neutral-200 last:border-b-0">
        <div class="text-[10px] font-bold uppercase tracking-wider text-neutral-500 mb-1">
            <a href="{{ $categoryUrl }}" class="hover:text-[#141414] transition">{{ $categoryName }}</a>
        </div>
        <h3 class="text-sm font-bold text-[#141414] leading-snug font-headline">
            <a href="{{ $articleUrl }}" class="group-hover:underline decoration-2 underline-offset-4 decoration-[#fa9000]">
                {{ $article->title }}
            </a>
        </h3>
        <div class="text-[11px] text-neutral-400 mt-1">
            {{ $timeAgo }}
        </div>
    </article>

@elseif($variant === 'video')
    <article class="group flex flex-col bg-[#1b1b1b] text-white">
        <a href="{{ $articleUrl }}" class="relative w-full aspect-video overflow-hidden bg-black block">
            <img src="{{ $imageUrl }}" alt="{{ $article->title }}" loading="lazy" class="w-full h-full object-cover opacity-90 group-hover:opacity-100 group-hover:scale-[1.03] transition duration-300">
            <div class="absolute inset-0 bg-black/25 flex items-center justify-center">
                <div class="w-10 h-10 bg-[#fa9000] text-[#141414] flex items-center justify-center group-hover:scale-110 transition">
                    <svg class="w-5 h-5 fill-current ml-0.5" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                </div>
            </div>
            <span class="absolute bottom-2 left-2 bg-black/85 text-[#fa9000] text-[10px] font-bold px-2 py-0.5 tracking-wider uppercase">
                Video
            </span>
        </a>
        <div class="p-3.5 space-y-2 grow flex flex-col justify-between">
            <h3 class="text-sm font-bold text-white leading-snug font-headline line-clamp-2">
                <a href="{{ $articleUrl }}" class="group-hover:text-[#fa9000] transition">
                    {{ $article->title }}
                </a>
            </h3>
            <div class="text-[11px] text-neutral-400 flex items-center justify-between pt-2 border-t border-neutral-800">
                <a href="{{ $categoryUrl }}" class="hover:text-white">{{ $categoryName }}</a>
                <span>{{ $timeAgo }}</span>
            </div>
        </div>
    </article>

@elseif($variant === 'category-hero')
    <article class="group relative bg-white border-b border-neutral-200 pb-6">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-5 lg:gap-7 items-center">
            <a href="{{ $articleUrl }}" class="md:col-span-7 relative block aspect-[16/10] sm:aspect-[16/9] overflow-hidden bg-neutral-900">
                <img src="{{ $imageUrl }}" alt="{{ $article->title }}" loading="lazy"
                    class="w-full h-full object-cover transition duration-500 group-hover:scale-[1.03]">
                @if($article->is_breaking)
                    <span class="absolute top-3 left-3 bg-[#d9252a] text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5">
                        Breaking
                    </span>
                @endif
            </a>

            <div class="md:col-span-5 flex flex-col justify-between space-y-3">
                <div class="space-y-2">
                    <div class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider">
                        <a href="{{ $categoryUrl }}" class="text-[#b45309] hover:text-[#141414]">{{ $categoryName }}</a>
                        <span class="text-neutral-300">&middot;</span>
                        <span class="text-neutral-500 font-medium normal-case">{{ $timeAgo }}</span>
                    </div>
                    <h3 class="text-xl lg:text-2xl font-extrabold text-[#141414] leading-tight font-headline">
                        <a href="{{ $articleUrl }}" class="group-hover:underline decoration-2 underline-offset-4 decoration-[#fa9000]">
                            {{ $article->title }}
                        </a>
                    </h3>
                    @if($showSummary && $article->summary)
                        <p class="text-xs sm:text-sm text-neutral-600 line-clamp-3 leading-relaxed">
                            {{ $article->summary }}
                        </p>
                    @endif
                </div>
                <div class="pt-2 flex items-center gap-2 text-[11px] text-neutral-500">
                    <span class="font-semibold text-neutral-800">By {{ $authorName }}</span>
                    <span>&middot;</span>
                    <span>{{ $article->reading_time_minutes ?? 3 }} min read</span>
                </div>
            </div>
        </div>
    </article>

@else
    <article class="group flex flex-col bg-white">
        @if($showImage)
            <a href="{{ $articleUrl }}" class="relative w-full aspect-[16/10] overflow-hidden bg-neutral-900 block mb-2.5">
                <img src="{{ $imageUrl }}" alt="{{ $article->title }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-[1.03] transition duration-300">
            </a>
        @endif

        <div class="flex flex-col justify-between grow space-y-1.5">
            <div class="space-y-1">
                <div class="text-[10px] font-bold uppercase tracking-wider text-neutral-500 truncate">
                    <a href="{{ $categoryUrl }}" class="hover:text-[#141414] transition">{{ $categoryName }}</a>
                </div>
                <h3 class="text-sm lg:text-base font-bold text-[#141414] leading-snug font-headline line-clamp-3 sm:line-clamp-2">
                    <a href="{{ $articleUrl }}" class="group-hover:underline decoration-2 underline-offset-4 decoration-[#fa9000]">
                        {{ $article->title }}
                    </a>
                </h3>
                @if($showSummary && $article->summary)
                    <p class="hidden sm:block text-xs text-neutral-600 line-clamp-2 leading-relaxed">
                        {{ $article->summary }}
                    </p>
                @endif
            </div>
            <div class="text-[11px] text-neutral-500 pt-1.5 flex items-center justify-between gap-1 truncate">
                <span class="truncate">{{ $timeAgo }}</span>
                <span class="hidden sm:inline truncate">By {{ $authorName }}</span>
            </div>
        </div>
    </article>
@endif
