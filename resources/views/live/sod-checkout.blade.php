@extends('layouts.news')

@php
    $meta = $pass->metadata ?? [];
    $initialStkStatus = $meta['stk_status'] ?? 'idle';
    $initialStkMessage = $meta['stk_message'] ?? '';
    $initialStkError = $meta['stk_error'] ?? '';
    $initialPhone = $meta['stk_phone'] ?? ($pass->buyer_phone ?: '');
@endphp

@section('content')
<div class="bg-slate-950 text-white py-12 border-b-4 border-[#d9252a]">
    <div class="max-w-xl mx-auto px-4 sm:px-6">
        @if(session('error'))
            <div class="mb-6 bg-red-950/90 border-l-4 border-red-500 text-red-100 p-4 rounded text-xs sm:text-sm">
                <strong class="uppercase mr-1">Notice:</strong> {{ session('error') }}
            </div>
        @endif

        <div class="bg-slate-900 border border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
            <div class="bg-[#0a1c3d] px-6 py-5 border-b border-slate-800 flex items-center justify-between gap-4">
                <div>
                    <span class="inline-block bg-[#d9252a]/20 text-red-300 border border-[#d9252a]/40 text-[10px] font-black uppercase tracking-widest px-2.5 py-0.5 rounded mb-2">
                        {{ $isMpesaCheckout ? 'Lipa na M-Pesa SOD Checkout' : 'SOD Stream Pass Checkout' }}
                    </span>
                    <h1 class="text-xl font-black font-headline text-white">{{ $pass->liveStream->title }}</h1>
                    <p class="text-xs text-slate-300 mt-1">Order Reference: <span class="font-mono text-white">{{ $pass->order_reference }}</span></p>
                </div>
                @if($isMpesaCheckout)
                    <img src="{{ asset('images/gateways/mpesa.jpg') }}" alt="M-Pesa" class="h-11 rounded-lg object-cover border border-emerald-500/30 shrink-0">
                @endif
            </div>

            <div class="p-6 space-y-5">
                <div class="flex items-center justify-between p-4 rounded-xl bg-slate-950 border border-slate-800">
                    <div>
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Amount Due</span>
                        <span class="text-2xl font-black text-emerald-400">{{ $pass->currency }} {{ number_format((float) $pass->amount, 0) }}</span>
                    </div>
                    <div class="text-right">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Payment Method</span>
                        <span class="text-sm font-bold text-white">{{ $isMpesaCheckout ? 'M-Pesa (STK Push)' : ($pass->paymentGateway?->name ?? strtoupper($pass->gateway_code)) }}</span>
                    </div>
                </div>

                @if($isMpesaCheckout)
                    <div
                        x-data="{
                            phone: @js($initialPhone),
                            status: @js($initialStkStatus === 'sent' && filled($pass->checkout_request_id) ? 'waiting' : ($initialStkStatus === 'failed' ? 'failed' : 'idle')),
                            message: @js($initialStkMessage),
                            error: @js($initialStkError),
                            receipt: '',
                            sending: false,
                            pollTimer: null,
                            init() {
                                if (this.status === 'waiting') {
                                    this.startPolling();
                                }
                            },
                            async sendPrompt() {
                                if (!this.phone || this.phone.trim().length < 9) {
                                    this.error = 'Please enter a valid Safaricom M-Pesa phone number (e.g. 0712345678).';
                                    this.status = 'failed';
                                    return;
                                }
                                this.sending = true;
                                this.error = '';
                                this.message = 'Sending M-Pesa prompt to your phone...';
                                try {
                                    const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                                    const res = await fetch(@js(route('sod.stk-push', $pass->order_reference)), {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': csrf
                                        },
                                        body: JSON.stringify({ phone: this.phone })
                                    });
                                    const data = await res.json();
                                    if (data.already_paid && data.redirect_url) {
                                        this.status = 'paid';
                                        window.location.href = data.redirect_url;
                                        return;
                                    }
                                    if (res.ok && data.success) {
                                        this.status = 'waiting';
                                        this.message = data.message || 'Check your phone and enter your M-Pesa PIN.';
                                        this.error = '';
                                        this.startPolling();
                                    } else {
                                        this.status = 'failed';
                                        this.error = data.message || 'Could not send M-Pesa prompt. Please try again.';
                                    }
                                } catch (e) {
                                    this.status = 'failed';
                                    this.error = 'Network error while contacting M-Pesa. Please try again.';
                                } finally {
                                    this.sending = false;
                                }
                            },
                            startPolling() {
                                if (this.pollTimer) clearInterval(this.pollTimer);
                                this.pollTimer = setInterval(() => this.checkStatus(), 3000);
                            },
                            async checkStatus() {
                                try {
                                    const res = await fetch(@js(route('sod.status', $pass->order_reference)), {
                                        headers: { 'Accept': 'application/json' }
                                    });
                                    const data = await res.json();
                                    if (data.is_paid && data.redirect_url) {
                                        clearInterval(this.pollTimer);
                                        this.status = 'paid';
                                        this.receipt = data.receipt || '';
                                        this.message = 'Payment confirmed! Unlocking your stream on this device...';
                                        setTimeout(() => { window.location.href = data.redirect_url; }, 900);
                                    } else if (data.status === 'failed') {
                                        clearInterval(this.pollTimer);
                                        this.status = 'failed';
                                        this.error = data.error || 'M-Pesa payment was cancelled or failed. You can retry below.';
                                    }
                                } catch (e) {}
                            }
                        }"
                        class="space-y-4">

                        <!-- Waiting for M-Pesa PIN -->
                        <div x-show="status === 'waiting'" x-cloak
                            class="p-4 rounded-xl bg-emerald-950/50 border border-emerald-500/40 space-y-2.5">
                            <div class="flex items-center gap-3">
                                <span class="w-5 h-5 rounded-full border-2 border-emerald-400 border-t-transparent animate-spin shrink-0"></span>
                                <div>
                                    <div class="font-black text-emerald-300 uppercase tracking-wider text-xs">Check Your Phone</div>
                                    <p class="text-slate-200 text-xs mt-0.5" x-text="message || 'Enter your M-Pesa PIN on the prompt sent to your phone.'"></p>
                                </div>
                            </div>
                            <p class="text-[11px] text-slate-400">
                                Keep this page open — your stream will unlock automatically on this device as soon as M-Pesa confirms payment.
                            </p>
                        </div>

                        <!-- Payment Confirmed -->
                        <div x-show="status === 'paid'" x-cloak
                            class="p-4 rounded-xl bg-emerald-500/20 border border-emerald-400 text-emerald-200 space-y-1 text-xs">
                            <div class="font-black uppercase tracking-wider text-emerald-300">Payment Confirmed!</div>
                            <p x-text="message"></p>
                            <p x-show="receipt" class="font-mono text-[11px] text-white">M-Pesa Receipt: <span x-text="receipt"></span></p>
                        </div>

                        <!-- Error / Cancelled -->
                        <div x-show="status === 'failed' && error" x-cloak
                            class="p-3.5 rounded-xl bg-red-950/80 border border-red-500/40 text-red-100 text-xs">
                            <strong class="block uppercase text-[10px] tracking-wider text-red-300 mb-0.5">M-Pesa Notice</strong>
                            <span x-text="error"></span>
                        </div>

                        <!-- Phone Input & Send / Retry Prompt -->
                        <div x-show="status !== 'paid'" class="space-y-3">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">
                                    M-Pesa Phone Number
                                </label>
                                <input type="tel" x-model="phone" placeholder="e.g. 0712345678 or 0112345678"
                                    class="w-full px-3.5 py-2.5 rounded-lg bg-slate-950 border border-slate-700 text-white text-sm font-mono focus:border-emerald-500 outline-none">
                            </div>

                            <button type="button" @click="sendPrompt()" :disabled="sending"
                                class="w-full py-3.5 px-6 rounded-xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-60 text-white font-black uppercase tracking-wider text-xs sm:text-sm transition cursor-pointer">
                                <span x-show="sending">Sending M-Pesa Prompt...</span>
                                <span x-show="!sending && status === 'waiting'">Resend M-Pesa Prompt</span>
                                <span x-show="!sending && status === 'failed'">Retry M-Pesa Payment &rarr;</span>
                                <span x-show="!sending && status === 'idle'">Send M-Pesa Prompt ({{ $pass->currency }} {{ number_format((float) $pass->amount, 0) }}) &rarr;</span>
                            </button>
                        </div>
                    </div>
                @else
                    @if($pass->paymentGateway?->instructions)
                        <div class="p-4 rounded-xl bg-amber-950/30 border border-amber-500/30 text-xs text-amber-200 leading-relaxed">
                            <strong class="block uppercase text-[10px] tracking-wider text-amber-400 mb-1">Payment Instructions</strong>
                            {{ $pass->paymentGateway->instructions }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('sod.complete', $pass->order_reference) }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">
                                Transaction / Confirmation Code <span class="text-slate-500 font-normal">(Optional)</span>
                            </label>
                            <input type="text" name="external_reference" value="{{ old('external_reference') }}"
                                placeholder="e.g. M-Pesa or Gateway Receipt Code"
                                class="w-full px-3.5 py-2.5 rounded-lg bg-slate-950 border border-slate-700 text-white text-sm focus:border-[#d9252a] outline-none">
                        </div>

                        <button type="submit"
                            class="w-full py-3.5 px-6 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black uppercase tracking-wider text-xs sm:text-sm transition cursor-pointer">
                            Confirm Payment &amp; Unlock Stream on This Device
                        </button>
                    </form>
                @endif

                <div class="text-center">
                    <a href="{{ route('sod.show', $pass->liveStream->slug) }}" class="text-xs text-slate-400 hover:text-white underline">
                        &larr; Back to Stream Page
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
