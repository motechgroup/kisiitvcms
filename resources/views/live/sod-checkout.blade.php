@extends('layouts.news')

@php
    $meta = $pass->metadata ?? [];
    $initialStkStatus = $meta['stk_status'] ?? 'idle';
    $initialStkMessage = $meta['stk_message'] ?? '';
    $initialStkError = $meta['stk_error'] ?? '';
    $initialPhone = $meta['stk_phone'] ?? ($pass->buyer_phone ?: '');
@endphp

@section('content')
<div class="bg-[#f7f7f7] text-[#141414] py-12 min-h-[80vh]">
    <div class="max-w-xl mx-auto px-4 sm:px-6">
        @if(session('error'))
            <div class="mb-6 bg-red-50 border border-red-200 border-l-4 border-l-[#d9252a] text-red-900 p-4 text-xs sm:text-sm">
                <strong class="uppercase mr-1">Notice:</strong> {{ session('error') }}
            </div>
        @endif

        <div class="bg-white border border-neutral-200 border-t-4 border-t-[#0151d6] shadow-xs overflow-hidden">
            <div class="bg-[#f7f7f7] px-6 py-5 border-b border-neutral-200 flex items-center justify-between gap-4">
                <div class="min-w-0">
                    <span class="block text-[10px] font-bold uppercase tracking-[0.14em] text-[#0151d6] mb-1">
                        {{ $isMpesaCheckout ? 'Lipa na M-Pesa Checkout' : 'Stream Pass Checkout' }}
                    </span>
                    <h1 class="text-xl font-black font-headline text-[#141414] leading-snug">{{ $pass->liveStream->title }}</h1>
                    <p class="text-xs text-neutral-600 mt-1">Order Reference: <span class="font-mono font-bold text-[#141414]">{{ $pass->order_reference }}</span></p>
                </div>
                @if($isMpesaCheckout)
                    <img src="{{ asset('images/gateways/mpesa.jpg') }}" alt="M-Pesa" class="h-11 object-cover border border-emerald-200 bg-white p-0.5 shrink-0">
                @endif
            </div>

            <div class="p-6 space-y-5">
                <div class="flex items-center justify-between p-4 bg-[#f7f7f7] border border-neutral-200">
                    <div>
                        <span class="block text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500">Amount Due</span>
                        @php $amt = (float) $pass->amount; @endphp
                        <span class="text-2xl font-black font-mono text-emerald-700">{{ $pass->currency }} {{ number_format($amt, fmod($amt, 1.0) !== 0.0 ? 2 : 0) }}</span>
                    </div>
                    <div class="text-right">
                        <span class="block text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500">Payment Method</span>
                        <span class="text-sm font-bold text-[#141414]">{{ $isMpesaCheckout ? 'M-Pesa (STK Push)' : ($pass->paymentGateway?->name ?? strtoupper($pass->gateway_code)) }}</span>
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
                            resendCooldown: @js($initialStkStatus === 'sent' && filled($pass->checkout_request_id) ? 20 : 0),
                            cooldownTimer: null,
                            init() {
                                if (this.status === 'waiting') {
                                    this.startPolling();
                                    this.startCooldown();
                                }
                            },
                            startCooldown(seconds = 20) {
                                if (this.cooldownTimer) clearInterval(this.cooldownTimer);
                                this.resendCooldown = seconds;
                                this.cooldownTimer = setInterval(() => {
                                    if (this.resendCooldown > 0) {
                                        this.resendCooldown--;
                                    } else {
                                        clearInterval(this.cooldownTimer);
                                    }
                                }, 1000);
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
                                        this.startCooldown(20);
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
                                        this.message = 'Payment confirmed! Opening your stream...';
                                        setTimeout(() => { window.location.href = data.redirect_url; }, 900);
                                    } else if (data.status === 'failed') {
                                        clearInterval(this.pollTimer);
                                        if (this.cooldownTimer) clearInterval(this.cooldownTimer);
                                        this.resendCooldown = 0;
                                        this.status = 'failed';
                                        this.error = data.error || 'M-Pesa payment was cancelled or failed. You can retry below.';
                                    }
                                } catch (e) {}
                            }
                        }"
                        class="space-y-4">

                        <!-- Waiting for M-Pesa PIN -->
                        <div x-show="status === 'waiting'" x-cloak
                            class="p-4 bg-emerald-50 border border-emerald-200 border-l-4 border-l-emerald-600 space-y-2">
                            <div class="flex items-center gap-3">
                                <span class="w-5 h-5 rounded-full border-2 border-emerald-600 border-t-transparent animate-spin shrink-0"></span>
                                <div>
                                    <div class="font-bold text-emerald-900 uppercase tracking-wider text-xs">Check Your Phone</div>
                                    <p class="text-emerald-800 text-xs mt-0.5" x-text="message || 'Enter your M-Pesa PIN on the prompt sent to your phone.'"></p>
                                </div>
                            </div>
                            <p class="text-[11px] text-emerald-700">
                                Keep this page open — your stream will open automatically as soon as M-Pesa confirms payment.
                            </p>
                        </div>

                        <!-- Payment Confirmed -->
                        <div x-show="status === 'paid'" x-cloak
                            class="p-4 bg-emerald-50 border border-emerald-200 border-l-4 border-l-emerald-600 text-emerald-900 space-y-1 text-xs">
                            <div class="font-bold uppercase tracking-wider text-emerald-800">Payment Confirmed</div>
                            <p x-text="message"></p>
                            <p x-show="receipt" class="font-mono text-[11px] text-[#141414]">M-Pesa Receipt: <span x-text="receipt"></span></p>
                        </div>

                        <!-- Error / Cancelled -->
                        <div x-show="status === 'failed' && error" x-cloak
                            class="p-3.5 bg-red-50 border border-red-200 border-l-4 border-l-[#d9252a] text-red-900 text-xs">
                            <strong class="block uppercase text-[10px] tracking-wider text-[#d9252a] mb-0.5">M-Pesa Notice</strong>
                            <span x-text="error"></span>
                        </div>

                        <!-- Phone Input & Send / Retry Prompt -->
                        <div x-show="status !== 'paid'" class="space-y-3">
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-[0.12em] text-neutral-600 mb-1.5">
                                    M-Pesa Phone Number
                                </label>
                                <input type="tel" x-model="phone" placeholder="e.g. 0712345678 or 0112345678"
                                    class="w-full px-3.5 py-2.5 bg-[#f7f7f7] border border-neutral-300 focus:bg-white focus:border-[#0151d6] text-[#141414] text-sm font-mono outline-none">
                            </div>

                            <button type="button" @click="sendPrompt()" :disabled="sending || (status === 'waiting' && resendCooldown > 0)"
                                class="w-full py-3.5 px-6 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white font-bold uppercase tracking-[0.12em] text-xs sm:text-sm transition cursor-pointer">
                                <span x-show="sending">Sending M-Pesa Prompt...</span>
                                <span x-show="!sending && status === 'waiting' && resendCooldown > 0" x-text="'Enter PIN on Phone (' + resendCooldown + 's)'"></span>
                                <span x-show="!sending && status === 'waiting' && resendCooldown <= 0">Resend M-Pesa Prompt</span>
                                <span x-show="!sending && status === 'failed'">Retry M-Pesa Payment &rarr;</span>
                                <span x-show="!sending && status === 'idle'">Send M-Pesa Prompt ({{ $pass->currency }} {{ number_format((float) $pass->amount, 0) }}) &rarr;</span>
                            </button>
                        </div>
                    </div>
                @elseif($isLiveExternalGateway ?? false)
                    <div class="p-4 bg-[#f7f7f7] border border-neutral-200 border-l-4 border-l-[#0151d6] text-xs text-neutral-700 leading-relaxed space-y-2">
                        <strong class="block uppercase text-[10px] tracking-wider text-[#0151d6]">Automatic Payment Verification</strong>
                        <p>
                            If you already approved the M-Pesa PIN prompt or paid by card on {{ $pass->paymentGateway?->name ?? strtoupper($pass->gateway_code) }}, click below to verify and unlock your stream on this device.
                        </p>
                    </div>

                    <div class="space-y-2.5">
                        <a href="{{ route('sod.callback', ['gateway' => $pass->gateway_code, 'reference' => $pass->order_reference]) }}"
                            class="w-full py-3.5 px-6 bg-[#0151d6] hover:bg-blue-700 text-white font-bold uppercase tracking-[0.12em] text-xs sm:text-sm transition flex items-center justify-center">
                            Verify Payment &amp; Unlock Stream &rarr;
                        </a>
                        <a href="{{ route('sod.show', $pass->liveStream->slug) }}"
                            class="w-full py-3 px-6 bg-[#141414] hover:bg-neutral-800 text-white font-bold uppercase tracking-[0.12em] text-xs transition flex items-center justify-center">
                            Start New Checkout on Stream Page
                        </a>
                    </div>
                @else
                    @if($pass->paymentGateway?->instructions)
                        <div class="p-4 bg-[#f7f7f7] border border-neutral-200 border-l-4 border-l-[#0151d6] text-xs text-neutral-700 leading-relaxed">
                            <strong class="block uppercase text-[10px] tracking-wider text-[#0151d6] mb-1">Payment Instructions</strong>
                            {{ $pass->paymentGateway->instructions }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('sod.complete', $pass->order_reference) }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-[0.12em] text-neutral-600 mb-1.5">
                                Transaction / Confirmation Code <span class="text-neutral-400 font-normal">(Optional)</span>
                            </label>
                            <input type="text" name="external_reference" value="{{ old('external_reference') }}"
                                placeholder="e.g. M-Pesa or Gateway Receipt Code"
                                class="w-full px-3.5 py-2.5 bg-[#f7f7f7] border border-neutral-300 focus:bg-white focus:border-[#0151d6] text-[#141414] text-sm outline-none">
                        </div>

                        <button type="submit"
                            class="w-full py-3.5 px-6 bg-[#141414] hover:bg-[#0151d6] text-white font-bold uppercase tracking-[0.12em] text-xs sm:text-sm transition cursor-pointer">
                            Confirm Payment &amp; Watch Stream
                        </button>
                    </form>
                @endif

                <div class="text-center pt-2 border-t border-neutral-200">
                    <a href="{{ route('sod.show', $pass->liveStream->slug) }}" class="text-xs font-semibold text-neutral-600 hover:text-[#0151d6] underline">
                        &larr; Back to Stream Page
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
