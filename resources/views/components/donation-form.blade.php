@props([
    'gateways',
    'liveStreamId' => null,
    'campaignId' => null,
    'currency' => 'KES',
    'presets' => [200, 500, 1000, 5000],
    'defaultAmount' => '500',
    'amountModel' => 'amount',
    'gatewayModel' => 'gateway',
    'submitLabel' => 'Proceed to Donate',
    'cancelAction' => null,
])

@php
    $activeGatewayCodes = $gateways->pluck('code')->values()->all();
    $firstGatewayCode = $activeGatewayCodes[0] ?? 'paystack';
@endphp

<form method="POST" action="{{ route('donations.store') }}" class="space-y-5 text-left"
    x-data="{ showOptional: false, availableGateways: @js($activeGatewayCodes) }"
    x-init="if (!availableGateways.includes({{ $gatewayModel }})) { {{ $gatewayModel }} = '{{ $firstGatewayCode }}'; }">
    @csrf

    @if($liveStreamId)
        <input type="hidden" name="live_stream_id" value="{{ $liveStreamId }}">
    @endif

    @if($campaignId)
        <input type="hidden" name="campaign_id" value="{{ $campaignId }}">
    @endif

    <!-- 1. Amount Selection -->
    <div>
        <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-500 mb-2">
            1. Select Amount ({{ $currency }})
        </label>
        <div class="grid grid-cols-4 gap-2 mb-2.5">
            @foreach($presets as $preset)
                <button type="button"
                    @click="{{ $amountModel }} = '{{ $preset }}'"
                    :class="{{ $amountModel }} == '{{ $preset }}'
                        ? 'bg-[#141414] text-white border-[#141414]'
                        : 'bg-[#f7f7f7] text-[#141414] border-neutral-300 hover:border-[#141414]'"
                    class="py-2.5 px-2 text-xs font-bold border transition text-center cursor-pointer">
                    {{ number_format($preset) }}
                </button>
            @endforeach
        </div>
        <div class="relative">
            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-neutral-500 font-mono text-xs font-bold">{{ $currency }}</span>
            <input type="number" name="amount" x-model="{{ $amountModel }}" min="10" step="any" required
                placeholder="Enter custom amount..."
                class="w-full bg-white border border-neutral-300 focus:border-[#141414] pl-12 pr-3.5 py-2.5 text-sm font-mono font-bold text-[#141414] placeholder-neutral-400 transition focus:outline-none">
        </div>
    </div>

    <!-- 2. Payment Method -->
    <div>
        <label class="block text-[11px] font-bold uppercase tracking-wider text-neutral-500 mb-2 {{ $gateways->count() === 1 ? 'text-center' : '' }}">
            2. Choose Payment Method
        </label>
        <div class="grid gap-3 {{ $gateways->count() === 1 ? 'grid-cols-1 max-w-[260px] mx-auto' : 'grid-cols-2' }}">
            @foreach($gateways as $gw)
                @php
                    $methodTagline = match ($gw->code) {
                        'mpesa', 'payhero' => 'Mobile Money (STK Push)',
                        'paystack' => strtoupper($currency) === 'KES' ? 'M-Pesa, Card & Apple Pay' : 'Card, Apple Pay & More',
                        'flutterwave' => 'Card, Mobile Money & Bank',
                        'paypal' => 'Cards & PayPal Balance',
                        default => $gw->currency,
                    };
                @endphp
                <label @click="{{ $gatewayModel }} = '{{ $gw->code }}'"
                    :class="{{ $gatewayModel }} === '{{ $gw->code }}'
                        ? 'border-2 border-[#141414] ring-1 ring-[#141414] bg-white'
                        : 'border border-neutral-300 bg-white opacity-85 hover:opacity-100 hover:border-neutral-500'"
                    class="relative overflow-hidden cursor-pointer transition flex flex-col">
                    <input type="radio" name="gateway_code" value="{{ $gw->code }}" x-model="{{ $gatewayModel }}" class="sr-only">

                    <div class="h-16 sm:h-18 w-full flex items-center justify-center overflow-hidden bg-[#f7f7f7] p-2 gap-2.5">
                        @if($gw->code === 'paystack')
                            @if(strtoupper($currency) === 'KES')
                                <img src="{{ asset('images/gateways/mpesa.jpg') }}" alt="M-Pesa" class="h-9 w-auto object-contain">
                            @endif
                            @if($gwLogo = $gw->logoUrl())
                                <img src="{{ $gwLogo }}" alt="{{ $gw->name }}" class="h-8 w-auto object-contain">
                            @endif
                        @elseif($gwLogo = $gw->logoUrl())
                            <img src="{{ $gwLogo }}" alt="{{ $gw->name }}" class="w-full h-full {{ in_array($gw->code, ['mpesa', 'payhero'], true) ? 'object-cover' : 'object-contain' }}">
                        @else
                            <div class="p-2 text-center">
                                <span class="text-sm font-extrabold uppercase tracking-wider text-[#141414] block">
                                    {{ ucfirst($gw->code) }}
                                </span>
                            </div>
                        @endif
                    </div>

                    <div class="px-2.5 py-2 bg-white border-t border-neutral-200 text-center">
                        <span class="text-[11px] font-semibold tracking-tight text-neutral-700 block truncate">
                            {{ $methodTagline }}
                        </span>
                    </div>

                    <!-- Selected Indicator Badge -->
                    <span x-show="{{ $gatewayModel }} === '{{ $gw->code }}'" x-cloak
                        class="absolute top-1.5 right-1.5 w-5 h-5 bg-[#0151d6] text-white flex items-center justify-center">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </span>
                </label>
            @endforeach
        </div>
    </div>

    <!-- 3. Streamlined Gateway Input -->
    <div x-show="{{ $gatewayModel }} === 'mpesa' || {{ $gatewayModel }} === 'payhero'" x-cloak class="bg-[#f7f7f7] border border-neutral-200 border-l-4 border-l-emerald-600 p-3.5 space-y-2">
        <label class="block text-[11px] font-bold uppercase tracking-wider text-emerald-800">
            M-Pesa Phone Number *
        </label>
        <input type="tel" name="donor_phone" value="{{ old('donor_phone') }}"
            :required="{{ $gatewayModel }} === 'mpesa' || {{ $gatewayModel }} === 'payhero'"
            placeholder="e.g. 0712345678"
            class="w-full bg-white border border-neutral-300 focus:border-[#141414] px-3.5 py-2.5 text-sm font-mono font-bold text-[#141414] placeholder-neutral-400 transition focus:outline-none">
    </div>

    <!-- Optional Details Accordion -->
    <div>
        <button type="button" @click="showOptional = !showOptional"
            class="text-xs font-semibold text-neutral-600 hover:text-[#141414] transition flex items-center gap-1.5 cursor-pointer">
            <span x-text="showOptional ? '− Hide optional details' : '+ Add name, email, or note (optional)'"></span>
        </button>

        <div x-show="showOptional" x-cloak class="mt-3 space-y-3 p-4 bg-[#f7f7f7] border border-neutral-200">
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-neutral-500 mb-1">Your Name (Optional)</label>
                <input type="text" name="donor_name" value="{{ old('donor_name', auth()->user()?->name) }}"
                    placeholder="e.g. Kisii TV Supporter"
                    class="w-full bg-white border border-neutral-300 focus:border-[#141414] px-3 py-2 text-xs text-[#141414] placeholder-neutral-400 focus:outline-none">
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-neutral-500 mb-1">Email for Receipt (Optional)</label>
                <input type="email" name="donor_email" value="{{ old('donor_email', auth()->user()?->email) }}"
                    placeholder="you@example.com"
                    class="w-full bg-white border border-neutral-300 focus:border-[#141414] px-3 py-2 text-xs text-[#141414] placeholder-neutral-400 focus:outline-none">
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-neutral-500 mb-1">Message (Optional)</label>
                <textarea name="message" rows="2" placeholder="Leave a quick note for Kisii TV..."
                    class="w-full bg-white border border-neutral-300 focus:border-[#141414] px-3 py-2 text-xs text-[#141414] placeholder-neutral-400 focus:outline-none">{{ old('message') }}</textarea>
            </div>

            <label class="flex items-center gap-2 text-xs text-neutral-600 cursor-pointer">
                <input type="checkbox" name="is_anonymous" value="1" {{ old('is_anonymous') ? 'checked' : '' }}
                    class="bg-white border-neutral-300 text-[#141414] focus:ring-0">
                <span>Keep my contribution anonymous</span>
            </label>
        </div>
    </div>

    <!-- Submit Action -->
    <div class="flex items-center justify-end gap-2.5 pt-3.5 border-t border-neutral-200">
        @if($cancelAction)
            <button type="button" @click="{{ $cancelAction }}"
                class="px-4 py-3 bg-[#f7f7f7] hover:bg-neutral-200 border border-neutral-300 text-neutral-700 text-xs font-bold uppercase tracking-wider transition cursor-pointer">
                Close
            </button>
        @endif

        <button type="submit"
            class="{{ $cancelAction ? 'flex-1' : 'w-full' }} py-3 px-5 bg-[#141414] hover:bg-[#0151d6] text-white hover:text-white font-bold text-xs uppercase tracking-wider transition cursor-pointer flex items-center justify-center gap-2">
            <span x-show="{{ $gatewayModel }} === 'mpesa' || {{ $gatewayModel }} === 'payhero'">Pay with M-Pesa &rarr;</span>
            <span x-show="{{ $gatewayModel }} === 'paystack'" x-cloak>Continue to Paystack &rarr;</span>
            <span x-show="{{ $gatewayModel }} === 'flutterwave'" x-cloak>Continue to Flutterwave &rarr;</span>
            <span x-show="{{ $gatewayModel }} === 'paypal'" x-cloak>Continue to PayPal &rarr;</span>
        </button>
    </div>
</form>
