@extends('layouts.news')

@section('title', 'Donation Campaigns & Initiatives — Support Kisii TV')

@section('content')
<div class="bg-white text-[#141414] min-h-screen py-10 sm:py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Section Header -->
        <div class="pt-4 pb-6 mb-10 border-t-4 border-[#141414] border-b border-neutral-200 max-w-4xl">
            <span class="text-[11px] font-bold uppercase tracking-widest text-[#b45309] block mb-2">Active Newsroom Campaigns</span>
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold font-headline tracking-tight text-[#141414] leading-tight">
                Support Our Special Projects &amp; Causes
            </h1>
            <p class="mt-3 text-sm sm:text-base text-neutral-600 leading-relaxed max-w-2xl">
                Explore our active grassroots initiatives, from funding undercover investigative series to equipping digital broadcast vans across Kenya.
            </p>
        </div>

        @if($campaigns->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
                @foreach($campaigns as $camp)
                    <div class="bg-white border border-neutral-200 hover:border-[#141414] flex flex-col justify-between transition group">
                        <div>
                            @if($camp->cover_image)
                                <div class="relative aspect-[16/9] overflow-hidden bg-neutral-900">
                                    <img src="{{ $camp->cover_image }}" alt="{{ $camp->title }}" class="w-full h-full object-cover group-hover:scale-[1.03] transition duration-500">
                                    @if($camp->is_featured)
                                        <span class="absolute top-2.5 left-2.5 bg-[#fa9000] text-[#141414] text-[10px] font-bold uppercase px-2 py-0.5 tracking-wider">
                                            Featured
                                        </span>
                                    @endif
                                </div>
                            @endif

                            <div class="p-5 space-y-3">
                                <h3 class="text-base sm:text-lg font-bold font-headline text-[#141414] leading-snug line-clamp-2">
                                    <a href="{{ route('campaigns.show', $camp->slug) }}" class="group-hover:underline decoration-2 underline-offset-4 decoration-[#fa9000]">
                                        {{ $camp->title }}
                                    </a>
                                </h3>

                                <p class="text-xs text-neutral-600 line-clamp-3 leading-relaxed">
                                    {{ $camp->summary ?: Str::limit($camp->description, 120) }}
                                </p>

                                <div class="pt-2">
                                    <div class="flex items-center justify-between text-xs mb-1.5 font-bold">
                                        <span class="text-emerald-700 font-mono">
                                            {{ $camp->currency }} {{ number_format($camp->total_raised ?? 0) }}
                                        </span>
                                        <span class="text-neutral-500 text-[11px]">
                                            Goal: {{ $camp->currency }} {{ number_format((float) $camp->target_amount) }}
                                        </span>
                                    </div>
                                    <div class="w-full bg-neutral-200 h-2 overflow-hidden">
                                        <div class="bg-[#141414] h-2 transition-all duration-500"
                                            style="width: {{ $camp->progressPercentage() }}%"></div>
                                    </div>
                                    <div class="flex items-center justify-between text-[11px] text-neutral-500 mt-1.5">
                                        <span>{{ $camp->progressPercentage() }}% funded</span>
                                        <span>{{ $camp->total_donors ?? 0 }} Supporters</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="p-5 pt-0">
                            <a href="{{ route('campaigns.show', $camp->slug) }}"
                                class="w-full py-2.5 px-4 bg-[#141414] hover:bg-[#fa9000] text-white hover:text-[#141414] font-bold text-xs uppercase tracking-wider text-center flex items-center justify-center gap-2 transition">
                                <span>Support This Campaign</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-8">
                {{ $campaigns->links() }}
            </div>
        @else
            <div class="bg-[#f7f7f7] border border-neutral-200 p-10 text-center space-y-3">
                <span class="inline-block px-3 py-1 bg-white border border-neutral-300 text-neutral-600 text-[11px] font-bold uppercase tracking-wider">No Active Campaigns</span>
                <h2 class="text-xl font-bold font-headline text-[#141414]">No Special Campaigns Running Right Now</h2>
                <p class="text-xs sm:text-sm text-neutral-600 max-w-lg mx-auto">
                    You can still support our ongoing independent newsroom reporting via our general donation fund.
                </p>
                <div class="pt-2">
                    <a href="{{ route('donations.index') }}" class="inline-block px-5 py-2.5 bg-[#141414] hover:bg-[#fa9000] text-white hover:text-[#141414] text-xs font-bold uppercase tracking-wider transition">
                        Visit General Donation Fund
                    </a>
                </div>
            </div>
        @endif

    </div>
</div>
@endsection
