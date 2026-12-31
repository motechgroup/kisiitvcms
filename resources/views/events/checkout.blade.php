@extends('layouts.news')

@php
    $title = 'Complete Ticket Payment — ' . $order->event->title;
    $meta = $order->metadata ?? [];
    $initialStkStatus = $meta['stk_status'] ?? 'idle';
    $initialStkMessage = $meta['stk_message'] ?? '';
    $initialStkError = $meta['stk_error'] ?? '';
    $initialPhone = $meta['stk_phone'] ?? ($order->buyer_phone ?: '');
@endphp

@section('content')
<div class="bg-slate-950 text-white min-h-screen py-10 px-3 sm:px-6">
    <div class="max-w-lg mx-auto bg-slate-900 border border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
        <div class="bg-slate-950 px-6 py-4 border-b border-slate-800 flex items-center justify-between gap-3">
            <div>
                <span class="text-[10px] font-black uppercase tracking-widest text-emerald-400">
                    {{ $isMpesaCheckout ? 'Lipa na M-Pesa Checkout' : 'Ticket Checkout' }}
                </span>
                <h1 class="text-lg font-black font-headline text-white mt-0.5">{{ $order->event->title }}</h1>
                <p class="text-xs text-slate-400 mt-0.5">Order Ref: <span class="font-mono text-white">{{ $order->order_reference }}</span></p>
            </div>
            @if($isMpesaCheckout)
                <img src="{{ asset('images/gateways/mpesa.jpg') }}" alt="M-Pesa" class="h-10 rounded-lg object-cover border border-emerald-500/30 shrink-0">
            @endif
        </div>

        <div class="p-6 space-y-5 text-xs">
            @if(session('error'))
                <div class="p-3.5 rounded-xl bg-red-950/80 border border-red-500/40 text-red-100">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-slate-950 border border-slate-800 rounded-xl p-4 space-y-2">
                <div class="flex justify-between gap-3">
                    <span class="text-slate-400">Attendee</span>
                    <span class="font-bold text-white text-right">{{ $order->buyer_name }}</span>
                </div>
                <div class="flex justify-between gap-3">
                    <span class="text-slate-400">Ticket Tier</span>
                    <span class="font-bold text-white text-right">{{ $order->ticketType->name }} (&times;{{ $order->quantity }})</span>
                </div>
                @if($order->buyer_phone || $order->buyer_email)
                    <div class="flex justify-between gap-3">
                        <span class="text-slate-400">Delivery</span>
                        <span class="font-semibold text-emerald-400 text-right">
                            {{ collect([$order->buyer_phone, $order->buyer_email])->filter()->implode(' · ') }}
                        </span>
                    </div>
                @endif
                <div class="flex justify-between pt-2 border-t border-slate-800 text-sm">
                    <span class="font-bold text-slate-300">Total Payable</span>
                    <span class="font-mono font-black text-emerald-400">{{ $order->currency }} {{ number_format((float) $order->total_amount, 0) }}</span>
                </div>
            </div>

            @if($isMpesaCheckout)
                <div
                    x-data="{
                        phone: @js($initialPhone),
                        status: @js($initialStkStatus === 'sent' && filled($order->checkout_request_id) ? 'waiting' : ($initialStkStatus === 'failed' ? 'failed' : 'idle')),
                        message: @js($initialStkMessage),
                        error: @js($initialStkError),
                        receipt: '',
                        sending: false,
                        pollTimer: null,
                        resendCooldown: @js($initialStkStatus === 'sent' && filled($order->checkout_request_id) ? 20 : 0),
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
                                const res = await fetch(@js(route('events.checkout.stk-push', $order->order_reference)), {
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
                                const res = await fetch(@js(route('events.checkout.status', $order->order_reference)), {
                                    headers: { 'Accept': 'application/json' }
                                });
                                const data = await res.json();
                                if (data.is_paid && data.redirect_url) {
                                    clearInterval(this.pollTimer);
                                    this.status = 'paid';
                                    this.receipt = data.receipt || '';
                                    this.message = 'Payment confirmed! Redirecting to your digital ticket...';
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
                        class="p-4 rounded-xl bg-emerald-950/50 border border-emerald-500/40 space-y-2.5">
                        <div class="flex items-center gap-3">
                            <span class="w-5 h-5 rounded-full border-2 border-emerald-400 border-t-transparent animate-spin shrink-0"></span>
                            <div>
                                <div class="font-black text-emerald-300 uppercase tracking-wider text-[11px]">Check Your Phone</div>
                                <p class="text-slate-200 text-xs mt-0.5" x-text="message || 'Enter your M-Pesa PIN on the prompt sent to your phone.'"></p>
                            </div>
                        </div>
                        <p class="text-[11px] text-slate-400">
                            Waiting for automatic Safaricom confirmation. This page will open your digital ticket automatically once paid.
                        </p>
                    </div>

                    <!-- Payment Confirmed -->
                    <div x-show="status === 'paid'" x-cloak
                        class="p-4 rounded-xl bg-emerald-500/20 border border-emerald-400 text-emerald-200 space-y-1">
                        <div class="font-black uppercase tracking-wider text-xs text-emerald-300">Payment Confirmed!</div>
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
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">
                                M-Pesa Phone Number
                            </label>
                            <input type="tel" x-model="phone" placeholder="e.g. 0712345678 or 0112345678"
                                class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm font-mono text-white focus:outline-none focus:border-emerald-500">
                        </div>

                        <button type="button" @click="sendPrompt()" :disabled="sending || (status === 'waiting' && resendCooldown > 0)"
                            class="w-full py-3.5 bg-emerald-500 hover:bg-emerald-400 disabled:opacity-60 text-slate-950 font-black uppercase tracking-wider rounded-xl transition cursor-pointer">
                            <span x-show="sending">Sending M-Pesa Prompt...</span>
                            <span x-show="!sending && status === 'waiting' && resendCooldown > 0" x-text="'Enter PIN on Phone (' + resendCooldown + 's)'"></span>
                            <span x-show="!sending && status === 'waiting' && resendCooldown <= 0">Resend M-Pesa Prompt</span>
                            <span x-show="!sending && status === 'failed'">Retry M-Pesa Payment &rarr;</span>
                            <span x-show="!sending && status === 'idle'">Send M-Pesa Prompt ({{ $order->currency }} {{ number_format((float) $order->total_amount, 0) }}) &rarr;</span>
                        </button>
                    </div>

                    <div class="text-center pt-1">
                        <a href="{{ route('events.show', $order->event->slug) }}" class="text-slate-400 hover:text-white underline text-xs">
                            &larr; Change Payment Method
                        </a>
                    </div>
                </div>
            @else
                <form method="POST" action="{{ route('events.checkout.complete', $order->order_reference) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">
                            Payment / Confirmation Code (Optional)
                        </label>
                        <input type="text" name="external_reference" placeholder="e.g. UBA48K92P1"
                            class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm font-mono text-white focus:outline-none focus:border-emerald-500">
                    </div>

                    <button type="submit"
                        class="w-full py-3.5 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black uppercase tracking-wider rounded-xl transition cursor-pointer">
                        Confirm Payment &amp; Issue Ticket &rarr;
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
