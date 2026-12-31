@extends('layouts.news')

@section('title', 'Complete Your Contribution — Kisii TV')

@section('content')
<div class="bg-[#f7f7f7] text-[#141414] py-12 min-h-[80vh]"
    x-data="{
        stkLoading: false,
        stkSent: {{ session('stk_result') ? 'true' : 'false' }},
        stkSuccess: {{ session('stk_result.success', true) ? 'true' : 'false' }},
        stkMessage: {{ Js::from(session('stk_result.message', 'STK Push prompt sent to ' . ($donation->donor_phone ?: 'your phone') . '. Enter your M-Pesa PIN to complete.')) }},
        pollingTimer: null,
        showReceiptInput: false,
        phone: '{{ $donation->donor_phone }}',
        externalRef: '{{ old('external_reference', $donation->external_reference) }}',

        init() {
            @if(in_array($donation->gateway_code, ['mpesa', 'payhero'], true) && $donation->status === 'pending')
                this.startPolling();
            @elseif($donation->gateway_code === 'paystack' && $donation->status === 'pending' && !empty($donation->paymentGateway?->public_key))
                this.$nextTick(() => this.payWithPaystack());
            @elseif($donation->gateway_code === 'flutterwave' && $donation->status === 'pending' && !empty($donation->paymentGateway?->public_key))
                this.$nextTick(() => this.payWithFlutterwave());
            @endif
        },

        triggerStkPush() {
            this.stkLoading = true;
            this.stkMessage = 'Sending M-Pesa STK Push to your handset...';

            fetch('{{ route('donations.stk-push', $donation->transaction_reference) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ phone: this.phone })
            })
            .then(res => res.json())
            .then(data => {
                this.stkLoading = false;
                this.stkSent = true;
                this.stkSuccess = data.success;
                this.stkMessage = data.message;

                if (data.success) {
                    this.startPolling();
                }
            })
            .catch(() => {
                this.stkLoading = false;
                this.stkSent = true;
                this.stkSuccess = false;
                this.stkMessage = 'Could not resend STK prompt. Please use Paybill {{ $donation->paymentGateway?->shortcode_or_merchant_id ?: '174379' }} Account {{ $donation->paymentGateway?->account_reference ?: 'KISIITV' }}.';
            });
        },

        startPolling() {
            if (this.pollingTimer) clearInterval(this.pollingTimer);
            let attempts = 0;
            this.pollingTimer = setInterval(() => {
                attempts++;
                if (attempts > 60) {
                    clearInterval(this.pollingTimer);
                    return;
                }

                fetch('{{ route('donations.status', $donation->transaction_reference) }}', {
                    headers: { 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.is_completed) {
                        clearInterval(this.pollingTimer);
                        window.location.href = data.redirect_url;
                    } else if (data.stk_status === 'failed') {
                        clearInterval(this.pollingTimer);
                        this.stkSent = true;
                        this.stkSuccess = false;
                        this.stkMessage = data.error || 'M-Pesa payment was cancelled or failed. Click Resend Prompt to try again.';
                    }
                })
                .catch(() => {});
            }, 2500);
        },

        payWithPaystack() {
            @if($donation->paymentGateway && !empty($donation->paymentGateway->public_key))
                let handler = PaystackPop.setup({
                    key: '{{ $donation->paymentGateway->public_key }}',
                    email: '{{ $donation->donor_email ?: "supporter@kisiitv.co.ke" }}',
                    amount: Math.round({{ $donation->amount }} * 100),
                    currency: '{{ $donation->currency ?: "KES" }}',
                    ref: '{{ $donation->transaction_reference }}',
                    channels: ['card', 'apple_pay'],
                    metadata: {
                        donor_name: '{{ addslashes($donation->donor_name) }}',
                        donor_phone: '{{ $donation->donor_phone }}'
                    },
                    callback: (response) => {
                        this.externalRef = response.reference;
                        $nextTick(() => document.getElementById('payment_complete_form').submit());
                    }
                });
                handler.openIframe();
            @else
                this.externalRef = 'PSTK-' + Math.random().toString(36).substring(2, 10).toUpperCase();
                $nextTick(() => document.getElementById('payment_complete_form').submit());
            @endif
        },

        payWithFlutterwave() {
            @if($donation->paymentGateway && !empty($donation->paymentGateway->public_key))
                FlutterwaveCheckout({
                    public_key: '{{ $donation->paymentGateway->public_key }}',
                    tx_ref: '{{ $donation->transaction_reference }}',
                    amount: {{ $donation->amount }},
                    currency: '{{ $donation->currency ?: "KES" }}',
                    payment_options: 'card,mobilemoneykenya,ussd',
                    customer: {
                        email: '{{ $donation->donor_email ?: "supporter@kisiitv.co.ke" }}',
                        phone_number: '{{ $donation->donor_phone ?: "" }}',
                        name: '{{ addslashes($donation->donor_name) }}'
                    },
                    customizations: {
                        title: 'Kisii TV Support',
                        description: 'Donation {{ $donation->transaction_reference }}',
                        logo: '{{ asset("images/kisii-tv-logo.png") }}'
                    },
                    callback: (data) => {
                        this.externalRef = data.transaction_id || data.tx_ref;
                        $nextTick(() => document.getElementById('payment_complete_form').submit());
                    }
                });
            @else
                this.externalRef = 'FLW-' + Math.random().toString(36).substring(2, 10).toUpperCase();
                $nextTick(() => document.getElementById('payment_complete_form').submit());
            @endif
        }
    }">

    <div class="max-w-xl mx-auto px-4 sm:px-6 lg:px-8">

        @if(session('error'))
            <div class="mb-6 p-4 bg-white border border-neutral-200 border-l-4 border-l-[#d9252a] text-red-950 text-xs font-semibold">
                {{ session('error') }}
            </div>
        @endif

        <div class="bg-white border border-neutral-200 border-t-4 border-t-[#141414] shadow-sm overflow-hidden">
            <!-- Header -->
            <div class="bg-[#f7f7f7] px-6 py-5 border-b border-neutral-200 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3.5">
                    @if($gwLogo = $donation->paymentGateway?->logoUrl())
                        <img src="{{ $gwLogo }}" alt="{{ $donation->gateway_code }}" class="h-10 w-16 object-contain bg-white border border-neutral-200 p-1 shrink-0">
                    @endif
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-widest text-[#b45309] block">
                            {{ strtoupper($donation->gateway_code) }} Instant Checkout
                        </span>
                        <h1 class="text-lg sm:text-2xl font-extrabold font-headline text-[#141414] mt-0.5">
                            {{ $donation->currency }} {{ number_format((float) $donation->amount, 2) }}
                        </h1>
                    </div>
                </div>
                <span class="px-3 py-1 bg-white border border-neutral-300 font-mono text-xs text-neutral-700 font-semibold">
                    {{ $donation->transaction_reference }}
                </span>
            </div>

            <div class="p-6 space-y-5">

                <!-- Attribution Strip -->
                @if($donation->campaign)
                    <div class="text-xs text-neutral-700 bg-[#f7f7f7] border border-neutral-200 border-l-4 border-l-[#0151d6] p-3.5 flex items-center justify-between">
                        <div>
                            <span class="text-[10px] uppercase font-bold text-[#b45309] block">Campaign:</span>
                            <span class="font-bold text-[#141414]">{{ $donation->campaign->title }}</span>
                        </div>
                        <a href="{{ route('campaigns.show', $donation->campaign->slug) }}" class="text-[#141414] hover:text-[#b45309] underline font-semibold shrink-0 ml-3">
                            &larr; Back
                        </a>
                    </div>
                @elseif($donation->liveStream)
                    <div class="text-xs text-neutral-700 bg-[#f7f7f7] border border-neutral-200 border-l-4 border-l-[#d9252a] p-3.5 flex items-center justify-between">
                        <div>
                            <span class="text-[10px] uppercase font-bold text-[#d9252a] block">Live Stream:</span>
                            <span class="font-bold text-[#141414]">{{ $donation->liveStream->title }}</span>
                        </div>
                        <a href="{{ route('live.show', $donation->liveStream->slug) }}" class="text-[#141414] hover:text-[#b45309] underline font-semibold shrink-0 ml-3">
                            &larr; Back
                        </a>
                    </div>
                @endif

                @if(in_array($donation->gateway_code, ['mpesa', 'payhero'], true))
                    <!-- M-Pesa STK Waiting Card -->
                    <div class="bg-[#f7f7f7] border border-neutral-200 border-t-2 border-t-emerald-600 p-5 space-y-4 text-center">
                        <div class="w-11 h-11 bg-emerald-600 text-white flex items-center justify-center mx-auto">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                        </div>

                        <div>
                            <h2 class="text-base font-extrabold text-[#141414]">Check Your Phone ({{ $donation->donor_phone }})</h2>
                            <p class="text-xs text-neutral-600 mt-1 leading-relaxed" x-text="stkMessage"></p>
                        </div>

                        <div class="flex items-center justify-center gap-2 pt-1">
                            <input type="tel" x-model="phone" placeholder="07XXXXXXXX"
                                class="w-40 bg-white border border-neutral-300 focus:border-[#141414] px-3 py-2 text-xs font-mono font-bold text-[#141414] text-center focus:outline-none">
                            <button type="button" @click="triggerStkPush()" :disabled="stkLoading"
                                class="py-2 px-4 bg-[#141414] hover:bg-[#0151d6] text-white hover:text-white font-bold text-xs uppercase tracking-wider transition cursor-pointer disabled:opacity-50">
                                <span x-text="stkLoading ? 'Sending...' : 'Resend Prompt'"></span>
                            </button>
                        </div>

                        @if($donation->gateway_code === 'mpesa')
                            <!-- Manual Paybill Fallback -->
                            <div class="grid grid-cols-2 gap-3 bg-white p-3.5 border border-neutral-200 text-xs text-left">
                                <div>
                                    <span class="text-[10px] uppercase text-neutral-500 font-bold block">Paybill / Till</span>
                                    <span class="font-mono font-extrabold text-emerald-700 text-sm">{{ $donation->paymentGateway?->shortcode_or_merchant_id ?: '174379' }}</span>
                                </div>
                                <div>
                                    <span class="text-[10px] uppercase text-neutral-500 font-bold block">Account</span>
                                    <span class="font-mono font-extrabold text-[#141414] text-sm">{{ $donation->paymentGateway?->account_reference ?: 'KISIITV' }}</span>
                                </div>
                            </div>
                        @endif
                    </div>

                @elseif($donation->gateway_code === 'paystack')
                    <div class="bg-[#f7f7f7] border border-neutral-200 border-t-2 border-t-[#141414] p-5 space-y-3 text-center">
                        @if(!empty($donation->paymentGateway?->public_key))
                            <h2 class="text-base font-extrabold text-[#141414]">Launching Paystack Secure Checkout...</h2>
                            <p class="text-xs text-neutral-600">
                                Complete your payment in the Paystack window. If it did not open, click below:
                            </p>
                            <button type="button" @click="payWithPaystack()"
                                class="py-2.5 px-5 bg-[#141414] hover:bg-[#0151d6] text-white hover:text-white font-bold text-xs uppercase tracking-wider transition cursor-pointer">
                                Re-open Paystack Window &rarr;
                            </button>
                        @else
                            <h2 class="text-base font-extrabold text-[#141414]">Paystack Sandbox Mode</h2>
                            <p class="text-xs text-neutral-600 leading-relaxed">
                                Paystack Public &amp; Secret keys are not configured yet in <strong>Admin &rarr; Payment Gateways</strong>. Once added, donors are redirected straight to Paystack's live checkout page.
                            </p>
                        @endif
                    </div>

                @elseif($donation->gateway_code === 'flutterwave')
                    <div class="bg-[#f7f7f7] border border-neutral-200 border-t-2 border-t-[#0151d6] p-5 space-y-3 text-center">
                        @if(!empty($donation->paymentGateway?->public_key))
                            <h2 class="text-base font-extrabold text-[#141414]">Launching Flutterwave Secure Checkout...</h2>
                            <p class="text-xs text-neutral-600">
                                Complete your payment in the Flutterwave window. If it did not open, click below:
                            </p>
                            <button type="button" @click="payWithFlutterwave()"
                                class="py-2.5 px-5 bg-[#141414] hover:bg-[#0151d6] text-white hover:text-white font-bold text-xs uppercase tracking-wider transition cursor-pointer">
                                Re-open Flutterwave Window &rarr;
                            </button>
                        @else
                            <h2 class="text-base font-extrabold text-[#141414]">Flutterwave Sandbox Mode</h2>
                            <p class="text-xs text-neutral-600 leading-relaxed">
                                Flutterwave Public &amp; Secret keys are not configured yet in <strong>Admin &rarr; Payment Gateways</strong>. Once added, donors are redirected straight to Flutterwave's live checkout page.
                            </p>
                        @endif
                    </div>

                @elseif($donation->gateway_code === 'paypal')
                    <div class="bg-[#f7f7f7] border border-neutral-200 border-t-2 border-t-[#141414] p-5 space-y-3 text-center">
                        <h2 class="text-base font-extrabold text-[#141414]">PayPal International Checkout</h2>
                        <p class="text-xs text-neutral-600">
                            Complete your international contribution via PayPal Wallet or Card.
                        </p>
                    </div>
                @endif

                <!-- Minimal 1-Click Completion Form -->
                <form id="payment_complete_form" method="POST" action="{{ route('donations.complete', $donation->transaction_reference) }}" class="space-y-3 pt-3 border-t border-neutral-200">
                    @csrf

                    <div>
                        <button type="button" @click="showReceiptInput = !showReceiptInput"
                            class="text-[11px] text-neutral-500 hover:text-[#141414] underline cursor-pointer font-medium">
                            <span x-text="showReceiptInput ? 'Hide receipt code' : 'Have an M-Pesa / receipt code? (Optional)'"></span>
                        </button>
                        <div x-show="showReceiptInput" x-cloak class="mt-2">
                            <input id="external_reference_input" type="text" name="external_reference" x-model="externalRef"
                                placeholder="e.g. QKA82M9X1P"
                                class="w-full bg-white border border-neutral-300 focus:border-[#141414] px-3.5 py-2 text-xs text-[#141414] focus:outline-none">
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-1">
                        <a href="{{ $donation->campaign ? route('campaigns.show', $donation->campaign->slug) : ($donation->liveStream ? route('live.show', $donation->liveStream->slug) : route('donations.index')) }}"
                            class="w-full sm:w-auto text-center px-5 py-2.5 bg-[#f7f7f7] hover:bg-neutral-200 border border-neutral-300 text-neutral-700 text-xs font-bold uppercase tracking-wider transition">
                            Cancel
                        </a>
                        <button type="submit"
                            class="w-full sm:w-auto px-6 py-3 bg-[#141414] hover:bg-[#0151d6] text-white hover:text-white font-bold text-xs uppercase tracking-wider transition cursor-pointer">
                            {{ in_array($donation->gateway_code, ['mpesa', 'payhero'], true) ? "I've Paid — Confirm Now" : 'Confirm & Complete Payment' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

@if($donation->gateway_code === 'paystack')
    <script src="https://js.paystack.co/v1/inline.js"></script>
@elseif($donation->gateway_code === 'flutterwave')
    <script src="https://checkout.flutterwave.com/v3.js"></script>
@endif
@endsection
