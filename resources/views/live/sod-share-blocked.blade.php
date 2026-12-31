@extends('layouts.news')

@section('title', $title ?? 'Single-Device Link Notice — '.$liveStream->title)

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
                    @if($reason === 'locked_to_other_device')
                        Single-Device Lock Active
                    @elseif($reason === 'revoked')
                        Access Revoked
                    @else
                        Link Expired
                    @endif
                </span>
                <h1 class="text-xl font-black font-headline text-[#141414] leading-snug">
                    @if($reason === 'locked_to_other_device')
                        This link is already bound to another device
                    @elseif($reason === 'revoked')
                        This shared stream link has been revoked
                    @else
                        This shared stream link has expired
                    @endif
                </h1>
            </div>
        </div>

        <div class="bg-[#f7f7f7] border border-neutral-200 p-4 text-xs sm:text-sm text-neutral-700 leading-relaxed space-y-2">
            @if($reason === 'locked_to_other_device')
                <p>
                    For broadcast protection, this special invite link is bound strictly to <strong>one device</strong> — the first device that opened it. Because multi-device opening was detected, playback is blocked on this browser/device.
                </p>
                <p class="text-xs text-neutral-500">
                    If you accidentally opened it in another browser on the same device, ask the administrator to reset the device lock or unlock your own individual pass below.
                </p>
            @elseif($reason === 'revoked')
                <p>
                    An administrator has disabled this private stream link (<strong class="font-mono">{{ $pass->order_reference }}</strong>). It can no longer be used to stream <strong>{{ $liveStream->title }}</strong>.
                </p>
            @else
                <p>
                    The viewing window for this private stream link (<strong class="font-mono">{{ $pass->order_reference }}</strong>) has ended.
                </p>
            @endif
        </div>

        <div class="pt-1 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
            <a href="{{ route('sod.show', $liveStream->slug) }}"
                class="flex-1 text-center px-5 py-3 bg-[#141414] hover:bg-[#0151d6] text-white text-xs font-bold uppercase tracking-[0.12em] transition">
                Get Individual Stream Pass &rarr;
            </a>
            <a href="{{ route('home') }}"
                class="text-center px-4 py-3 border border-neutral-300 bg-white hover:border-[#141414] text-[#141414] text-xs font-bold uppercase tracking-wider transition">
                Kisii TV Home
            </a>
        </div>
    </div>
</div>
@endsection
