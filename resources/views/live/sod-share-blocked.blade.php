@extends('layouts.news')

@section('title', $title ?? $liveStream->title)

@section('content')
<div class="bg-[#f7f7f7] min-h-[70vh] py-12 px-4 sm:px-6 lg:px-8 flex items-center justify-center">
    <div class="max-w-lg w-full bg-white border border-neutral-200 border-t-4 {{ $reason === 'locked_to_other_device' ? 'border-t-[#d9252a]' : 'border-t-amber-500' }} shadow-lg p-6 sm:p-8 space-y-5">
        <div class="flex items-start gap-4">
            <div class="w-12 h-12 shrink-0 flex items-center justify-center {{ $reason === 'locked_to_other_device' ? 'bg-red-50 text-[#d9252a]' : 'bg-amber-50 text-amber-600' }} border border-neutral-200">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
            </div>
            <div class="space-y-1.5">
                <span class="inline-block text-[10px] font-black uppercase tracking-[0.14em] px-2 py-0.5 {{ $reason === 'locked_to_other_device' ? 'bg-[#d9252a] text-white' : 'bg-amber-500 text-slate-950' }}">
                    @if($reason === 'revoked')
                        Access Unavailable
                    @elseif($reason === 'expired')
                        Link Expired
                    @else
                        Access Unavailable
                    @endif
                </span>
                <h1 class="text-xl font-black font-headline text-[#141414] leading-snug">
                    @if($reason === 'revoked')
                        This stream link is no longer active
                    @elseif($reason === 'expired')
                        This stream link has expired
                    @else
                        This stream link cannot be opened
                    @endif
                </h1>
            </div>
        </div>

        <div class="bg-[#f7f7f7] border border-neutral-200 p-4 text-xs sm:text-sm text-neutral-700 leading-relaxed">
            @if($reason === 'revoked')
                <p>
                    This private link for <strong>{{ $liveStream->title }}</strong> is no longer active.
                </p>
            @elseif($reason === 'expired')
                <p>
                    The viewing window for <strong>{{ $liveStream->title }}</strong> using this link has ended.
                </p>
            @else
                <p>
                    This stream link is unavailable on this device. You can unlock an individual stream pass below to watch <strong>{{ $liveStream->title }}</strong>.
                </p>
            @endif
        </div>

        <div class="pt-1 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
            <a href="{{ route('sod.show', $liveStream->slug) }}"
                class="flex-1 text-center px-5 py-3 bg-[#141414] hover:bg-[#0151d6] text-white text-xs font-bold uppercase tracking-[0.12em] transition">
                Get Stream Pass &rarr;
            </a>
            <a href="{{ route('home') }}"
                class="text-center px-4 py-3 border border-neutral-300 bg-white hover:border-[#141414] text-[#141414] text-xs font-bold uppercase tracking-wider transition">
                Kisii TV Home
            </a>
        </div>
    </div>
</div>
@endsection
