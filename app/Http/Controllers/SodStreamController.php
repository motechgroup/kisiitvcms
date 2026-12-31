<?php

namespace App\Http\Controllers;

use App\Mail\SodPassConfirmationMail;
use App\Models\Category;
use App\Models\LiveStream;
use App\Models\PaymentGateway;
use App\Models\StreamAccessPass;
use App\Services\GeoLocationService;
use App\Services\MpesaService;
use App\Services\PayHeroService;
use App\Services\PaymentGatewayService;
use App\Services\SecurityShieldService;
use App\Services\SmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SodStreamController extends Controller
{
    public function __construct(
        protected PaymentGatewayService $gatewayService,
        protected SmsService $smsService,
        protected MpesaService $mpesaService,
        protected GeoLocationService $geoLocationService,
        protected PayHeroService $payHeroService
    ) {}

    /**
     * Display the SOD (Streaming On Demand) player or paywall gate.
     * Raw embed URLs are NEVER rendered in HTML unless this exact browser/device holds a valid paid pass.
     */
    public function show(Request $request, LiveStream $liveStream): View|RedirectResponse|Response
    {
        if (! $liveStream->is_sod) {
            return redirect()->route('live.show', $liveStream->slug);
        }

        $isStaffPreview = auth()->check() && auth()->user()->canAccessAdmin();

        if (! $liveStream->is_active && ! $isStaffPreview) {
            abort(404);
        }

        $navCategories = Category::cachedNavCategories();
        $countryCode = $this->geoLocationService->resolveCountryCode($request);
        $pricing = $liveStream->resolveSodPricing($countryCode);
        $activeGateways = MpesaService::gatewaysForTicketingAndSod($pricing['currency']);

        $activePass = $this->resolveAuthorizedPass($request, $liveStream);
        $hasAccess = $activePass !== null || $isStaffPreview;
        $isScheduled = $liveStream->isScheduledUpcoming();
        $isBlankFeed = $liveStream->isBlankFeed();
        $canPlayStream = $hasAccess && ! $isBlankFeed && (! $isScheduled || $isStaffPreview);

        if ($activePass) {
            $this->recordWatchTelemetry($request, $activePass, $countryCode);
        }

        if ($canPlayStream) {
            $liveStream->increment('viewer_count');
        }

        $currency = $pricing['currency'];
        $resolvedPrice = (float) $pricing['price'];
        $priceDecimals = fmod($resolvedPrice, 1.0) !== 0.0 ? 2 : 0;
        $priceLabel = $resolvedPrice > 0
            ? $currency.' '.number_format($resolvedPrice, $priceDecimals)
            : 'Free Pass';
        $scheduleNote = ($isScheduled || $liveStream->hasUpcomingCountdown()) && $liveStream->scheduled_at
            ? ' Scheduled for '.$liveStream->scheduled_at->timezone('Africa/Nairobi')->format('D, M j, Y \a\t g:i A').' EAT.'
            : '';

        $title = $liveStream->title;
        $metaDescription = trim(($liveStream->description ?: "Watch {$liveStream->title} live on Kisii TV ({$priceLabel}).").$scheduleNote);
        $ogTitle = $liveStream->title.' — '.$priceLabel.' | Kisii TV Live';
        $ogDescription = $metaDescription;
        $ogImage = $liveStream->posterUrl();
        $canonicalUrl = $liveStream->sodUrl();
        $ogUrl = $request->fullUrl();

        $cookieName = StreamAccessPass::deviceCookieName($liveStream->id);
        $staleCookie = $activePass === null && $request->hasCookie($cookieName);

        $response = response()
            ->view('live.sod', compact(
                'liveStream',
                'hasAccess',
                'canPlayStream',
                'isScheduled',
                'isBlankFeed',
                'activePass',
                'isStaffPreview',
                'activeGateways',
                'navCategories',
                'pricing',
                'countryCode',
                'title',
                'metaDescription',
                'ogTitle',
                'ogDescription',
                'ogImage',
                'canonicalUrl',
                'ogUrl'
            ))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private')
            ->header('X-LiteSpeed-Cache-Control', 'no-cache')
            ->header('Vary', 'CF-IPCountry, CloudFront-Viewer-Country, X-Country-Code, Cookie');

        if ($staleCookie) {
            $response->withCookie(Cookie::forget($cookieName, '/', config('session.domain')));
        }

        return $response;
    }

    /**
     * Initiate SOD payment from the paywall modal (Paystack direct checkout or manual/test fallback).
     */
    public function purchase(Request $request, LiveStream $liveStream): RedirectResponse
    {
        abort_unless($liveStream->is_sod && $liveStream->is_active, 404);

        $validated = $request->validate([
            'buyer_name' => ['nullable', 'string', 'max:150'],
            'buyer_phone' => ['nullable', 'string', 'max:40'],
            'buyer_email' => ['nullable', 'email', 'max:150'],
            'gateway_code' => ['nullable', 'string', 'max:50'],
        ]);

        $countryCode = $this->geoLocationService->resolveCountryCode($request);
        $pricing = $liveStream->resolveSodPricing($countryCode);
        $amount = max(0, (float) $pricing['price']);
        $passCurrency = $pricing['currency'];

        $normalizedPhone = filled($validated['buyer_phone'] ?? null)
            ? $this->smsService->normalizePhone((string) $validated['buyer_phone'])
            : null;
        $buyerEmail = filled($validated['buyer_email'] ?? null)
            ? trim((string) $validated['buyer_email'])
            : null;
        $buyerName = filled($validated['buyer_name'] ?? null)
            ? trim((string) $validated['buyer_name'])
            : (auth()->user()?->name ?: 'SOD Viewer');

        $availableGateways = MpesaService::gatewaysForTicketingAndSod($passCurrency);
        $mpesaAllowed = $passCurrency === 'KES' && MpesaService::isCheckoutEnabled();
        $requestedGateway = $validated['gateway_code'] ?? null;
        if ($requestedGateway === 'mpesa' && ! $mpesaAllowed) {
            $requestedGateway = null;
        }
        $gatewayCode = $requestedGateway
            ?: $availableGateways->first()?->code
            ?: ($passCurrency === 'KES' ? 'paystack' : '');
        $isMpesaCheckout = $mpesaAllowed && $gatewayCode === 'mpesa';
        $isPayHeroCheckout = $passCurrency === 'KES' && $gatewayCode === 'payhero';

        if ($amount > 0 && ($isMpesaCheckout || $isPayHeroCheckout) && blank($normalizedPhone)) {
            return back()->withInput()->withErrors([
                'buyer_phone' => 'Enter your M-Pesa phone number to receive the payment prompt.',
            ]);
        }
        $gateway = ($amount > 0 && $isMpesaCheckout)
            ? PaymentGateway::where('code', 'mpesa')->first()
            : (($amount > 0 && $gatewayCode !== '') ? PaymentGateway::where('code', $gatewayCode)->where('is_active', true)->first() : null);

        $orderReference = StreamAccessPass::generateOrderReference();
        $defaultExpiry = $liveStream->defaultPassExpiresAt();
        $passMetadata = [
            'pricing_country' => $countryCode,
            'is_international_pricing' => $pricing['is_international'],
            'buyer_ip' => $this->geoLocationService->resolveClientIp($request) ?? $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 220),
            'initiated_at' => now()->toDateTimeString(),
        ];

        $passAttributes = [
            'live_stream_id' => $liveStream->id,
            'user_id' => auth()->id(),
            'payment_gateway_id' => $gateway?->id,
            'gateway_code' => $amount <= 0 ? 'free' : ($isMpesaCheckout ? 'mpesa' : ($gateway?->code ?? $gatewayCode)),
            'order_reference' => $orderReference,
            'buyer_name' => $buyerName,
            'buyer_email' => $buyerEmail,
            'buyer_phone' => $normalizedPhone,
            'amount' => $amount,
            'currency' => $passCurrency,
            'status' => 'pending',
            'access_token' => StreamAccessPass::generateAccessToken(),
            'expires_at' => $defaultExpiry,
            'metadata' => $passMetadata,
        ];

        // If price is 0, create & unlock immediately bound to this device
        if ($amount <= 0) {
            $pass = StreamAccessPass::create($passAttributes);

            return $this->bindPassToCurrentDeviceAndRedirect($request, $pass, 'FREE-SOD');
        }

        if (! $gateway && ! $isMpesaCheckout) {
            return back()->withInput()->with('error', 'No active payment gateway is currently configured for '.$passCurrency.'.');
        }

        // M-Pesa Daraja STK Push Checkout (SOD Only, KES only)
        if ($isMpesaCheckout) {
            $pass = StreamAccessPass::create($passAttributes);

            if ($normalizedPhone) {
                $stk = $this->mpesaService->initiateCheckoutStkPush(
                    phone: $normalizedPhone,
                    amount: $amount,
                    accountReference: $pass->order_reference,
                    transactionDesc: 'KisiiTV SOD'
                );

                $meta = $pass->metadata ?? [];
                $meta['stk_phone'] = $stk['phone'] ?? MpesaService::formatPhoneNumber($normalizedPhone);
                $meta['stk_message'] = $stk['message'];
                $meta['stk_status'] = $stk['success'] ? 'sent' : 'failed';
                $meta['stk_error'] = $stk['success'] ? null : $stk['message'];
                $meta['stk_sent_at'] = now()->toDateTimeString();

                $pass->update([
                    'checkout_request_id' => $stk['checkout_request_id'] ?? $pass->checkout_request_id,
                    'metadata' => $meta,
                ]);
            }

            return redirect()->route('sod.checkout', $pass->order_reference);
        }

        // Store pending checkout attributes in cache instead of inserting unfinished pending rows into DB
        $draftPayload = array_merge($passAttributes, [
            'expires_at' => $defaultExpiry->toIso8601String(),
        ]);

        // PayHero M-Pesa STK Push Checkout (Cache-backed until confirmed successful — zero pending DB rows)
        if ($isPayHeroCheckout && $gateway) {
            $stk = $this->payHeroService->initiateStkPush(
                phone: (string) $normalizedPhone,
                amount: $amount,
                externalReference: $orderReference,
                gateway: $gateway,
                customerName: $buyerName
            );

            $draftPayload['checkout_request_id'] = $stk['payhero_reference'] ?? ($stk['checkout_request_id'] ?? null);
            $meta = is_array($draftPayload['metadata'] ?? null) ? $draftPayload['metadata'] : [];
            $meta['payhero_reference'] = $stk['payhero_reference'] ?? null;
            $meta['stk_phone'] = $stk['phone'] ?? MpesaService::formatPhoneNumber((string) $normalizedPhone);
            $meta['stk_message'] = $stk['message'];
            $meta['stk_status'] = $stk['success'] ? 'sent' : 'failed';
            $meta['stk_error'] = $stk['success'] ? null : $stk['message'];
            $meta['stk_sent_at'] = now()->toDateTimeString();
            $meta['stk_last_queried_at'] = now()->toDateTimeString();
            $draftPayload['metadata'] = $meta;

            Cache::put(self::pendingDraftCacheKey($orderReference), $draftPayload, now()->addHours(12));

            return redirect()->route('sod.checkout', $orderReference);
        }

        // Direct hosted Paystack checkout (no DB pass row saved until payment succeeds)
        if ($gateway && $gateway->code === 'paystack') {
            $callbackUrl = route('sod.callback', [
                'gateway' => 'paystack',
                'order' => $orderReference,
            ]);

            $init = $this->gatewayService->initializePaystackPayment(
                gateway: $gateway,
                amount: $amount,
                email: $buyerEmail ?: 'sod@kisiitv.co.ke',
                reference: $orderReference,
                callbackUrl: $callbackUrl,
                metadata: [
                    'type' => 'sod_stream',
                    'live_stream_id' => $liveStream->id,
                    'stream_title' => $liveStream->title,
                    'buyer_name' => $buyerName,
                    'buyer_phone' => $normalizedPhone,
                    'buyer_email' => $buyerEmail,
                    'pricing_country' => $countryCode,
                    'is_international_pricing' => $pricing['is_international'],
                ],
                currency: $passCurrency
            );

            if ($init['url']) {
                Cache::put(self::pendingDraftCacheKey($orderReference), $draftPayload, now()->addDays(2));

                return redirect()->away($init['url']);
            }

            if ($init['error']) {
                return back()->withInput()->with('error', $init['error']);
            }
        }

        // Direct hosted Flutterwave checkout (no DB pass row saved until payment succeeds)
        if ($gateway && $gateway->code === 'flutterwave') {
            $callbackUrl = route('sod.callback', [
                'gateway' => 'flutterwave',
                'order' => $orderReference,
            ]);

            $init = $this->gatewayService->initializeFlutterwavePayment(
                gateway: $gateway,
                amount: $amount,
                reference: $orderReference,
                callbackUrl: $callbackUrl,
                customer: [
                    'name' => $buyerName,
                    'email' => $buyerEmail ?: 'sod@kisiitv.co.ke',
                    'phone' => $normalizedPhone,
                    'title' => $liveStream->title,
                    'description' => "Kisii TV SOD Pass ({$passCurrency} {$amount})",
                ],
                currency: $passCurrency
            );

            if ($init['url']) {
                Cache::put(self::pendingDraftCacheKey($orderReference), $draftPayload, now()->addDays(2));

                return redirect()->away($init['url']);
            }

            if ($init['error']) {
                return back()->withInput()->with('error', $init['error']);
            }
        }

        $pass = StreamAccessPass::create($passAttributes);

        return redirect()->route('sod.checkout', $pass->order_reference);
    }

    /**
     * Fallback / STK checkout page for SOD (supports DB passes and deferred Cache-backed PayHero sessions).
     */
    public function checkout(Request $request, string $reference): View|RedirectResponse|Response
    {
        $pass = StreamAccessPass::with(['liveStream', 'paymentGateway'])->where('order_reference', $reference)->first();
        $draft = ! $pass ? Cache::get(self::pendingDraftCacheKey($reference)) : null;

        if (! $pass && is_array($draft)) {
            $pass = new StreamAccessPass($draft);
            $pass->setRelation('liveStream', LiveStream::find((int) ($draft['live_stream_id'] ?? 0)));
            $pass->setRelation('paymentGateway', PaymentGateway::find((int) ($draft['payment_gateway_id'] ?? 0)));
        }

        if (! $pass || ! $pass->liveStream) {
            return redirect()->route('live.index')->with('error', 'Checkout session was not found or has expired.');
        }

        if ($pass->status === 'revoked') {
            return redirect()->route('sod.show', $pass->liveStream->slug)
                ->with('error', 'This stream pass has been revoked by the administrator.');
        }

        if ($pass->exists && $pass->isPaidAndActive()) {
            if ($pass->device_fingerprint_hash === null) {
                return $this->bindPassToCurrentDeviceAndRedirect($request, $pass, $pass->external_reference ?: $pass->order_reference);
            }

            return redirect()->route('sod.show', $pass->liveStream->slug);
        }

        $isLiveExternalGateway = $pass->paymentGateway
            && ! $pass->paymentGateway->is_test_mode
            && filled($pass->paymentGateway->secret_key);

        // If user returned to fallback checkout page after paying via Paystack, verify automatically
        if ($pass->status === 'pending' && $pass->gateway_code === 'paystack' && $pass->paymentGateway && filled($pass->paymentGateway->secret_key)) {
            $txData = $this->gatewayService->verifyPaystackTransaction($pass->order_reference, $pass->paymentGateway);
            if (is_array($txData)) {
                $this->applyPaystackTransactionData($pass, $txData);

                return $this->bindPassToCurrentDeviceAndRedirect($request, $pass->fresh(), $pass->order_reference);
            }
        }

        $navCategories = Category::cachedNavCategories();
        $isMpesaCheckout = ($pass->gateway_code === 'mpesa' && MpesaService::isCheckoutConfigured())
            || $pass->gateway_code === 'payhero';

        return response()
            ->view('live.sod-checkout', compact('pass', 'navCategories', 'isMpesaCheckout', 'isLiveExternalGateway'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private')
            ->header('X-LiteSpeed-Cache-Control', 'no-cache')
            ->header('Vary', 'CF-IPCountry, CloudFront-Viewer-Country, X-Country-Code, Cookie');
    }

    /**
     * Initiate or retry an M-Pesa / PayHero STK Push for a pending SOD pass or draft.
     */
    public function initiateStkPush(Request $request, string $reference): JsonResponse
    {
        $pass = StreamAccessPass::where('order_reference', $reference)->first();
        if ($pass && $pass->status === 'paid') {
            return response()->json([
                'success' => true,
                'already_paid' => true,
                'message' => 'This stream pass is already paid.',
                'redirect_url' => route('sod.unlock', $pass->order_reference),
            ]);
        }

        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{9,20}$/'],
        ]);

        $normalizedPhone = $this->smsService->normalizePhone($validated['phone']);

        $draftKey = self::pendingDraftCacheKey($reference);
        $draft = ! $pass ? Cache::get($draftKey) : null;

        if (! $pass && is_array($draft) && ($draft['gateway_code'] ?? '') === 'payhero') {
            $gateway = PaymentGateway::where('code', 'payhero')->first();
            $stk = $this->payHeroService->initiateStkPush(
                phone: $normalizedPhone,
                amount: (float) ($draft['amount'] ?? 0),
                externalReference: $reference,
                gateway: $gateway,
                customerName: (string) ($draft['buyer_name'] ?? 'SOD Viewer')
            );

            $draft['buyer_phone'] = $normalizedPhone;
            $draft['checkout_request_id'] = $stk['payhero_reference'] ?? ($draft['checkout_request_id'] ?? null);
            $meta = is_array($draft['metadata'] ?? null) ? $draft['metadata'] : [];
            $meta['payhero_reference'] = $stk['payhero_reference'] ?? ($meta['payhero_reference'] ?? null);
            $meta['stk_phone'] = $stk['phone'] ?? MpesaService::formatPhoneNumber($normalizedPhone);
            $meta['stk_message'] = $stk['message'];
            $meta['stk_status'] = $stk['success'] ? 'sent' : 'failed';
            $meta['stk_error'] = $stk['success'] ? null : $stk['message'];
            $meta['stk_sent_at'] = now()->toDateTimeString();
            $meta['stk_last_queried_at'] = now()->toDateTimeString();
            $draft['metadata'] = $meta;
            Cache::put($draftKey, $draft, now()->addHours(12));

            return response()->json($stk, $stk['success'] ? 200 : 422);
        }

        if (! $pass) {
            return response()->json([
                'success' => false,
                'message' => 'Checkout session expired. Please refresh and start again.',
            ], 404);
        }

        $pass->update(['buyer_phone' => $normalizedPhone]);

        if ($pass->gateway_code === 'payhero') {
            $gateway = $pass->paymentGateway ?? PaymentGateway::where('code', 'payhero')->first();
            $stk = $this->payHeroService->initiateStkPush(
                phone: $normalizedPhone,
                amount: (float) $pass->amount,
                externalReference: $pass->order_reference,
                gateway: $gateway,
                customerName: $pass->buyer_name
            );
            $checkoutReqId = $stk['payhero_reference'] ?? ($stk['checkout_request_id'] ?? $pass->checkout_request_id);
        } else {
            $stk = $this->mpesaService->initiateCheckoutStkPush(
                phone: $normalizedPhone,
                amount: (float) $pass->amount,
                accountReference: $pass->order_reference,
                transactionDesc: 'KisiiTV SOD'
            );
            $checkoutReqId = $stk['checkout_request_id'] ?? $pass->checkout_request_id;
        }

        $meta = $pass->metadata ?? [];
        $meta['stk_phone'] = $stk['phone'] ?? MpesaService::formatPhoneNumber($normalizedPhone);
        $meta['stk_message'] = $stk['message'];
        $meta['stk_status'] = $stk['success'] ? 'sent' : 'failed';
        $meta['stk_error'] = $stk['success'] ? null : $stk['message'];
        $meta['stk_sent_at'] = now()->toDateTimeString();
        unset($meta['stk_last_queried_at']);

        $pass->update([
            'checkout_request_id' => $checkoutReqId,
            'metadata' => $meta,
        ]);

        return response()->json($stk, $stk['success'] ? 200 : 422);
    }

    /**
     * Poll SOD pass payment status (with Daraja / PayHero status query fallback).
     */
    public function status(string $reference): JsonResponse
    {
        $pass = StreamAccessPass::where('order_reference', $reference)->first();
        if ($pass && $pass->status === 'paid') {
            return response()->json([
                'status' => 'paid',
                'is_paid' => true,
                'receipt' => $pass->external_reference,
                'redirect_url' => route('sod.unlock', $pass->order_reference),
            ]);
        }

        $draftKey = self::pendingDraftCacheKey($reference);
        $draft = ! $pass ? Cache::get($draftKey) : null;

        if (! $pass && is_array($draft) && ($draft['gateway_code'] ?? '') === 'payhero') {
            $meta = is_array($draft['metadata'] ?? null) ? $draft['metadata'] : [];
            $stkStatus = $meta['stk_status'] ?? 'pending';
            $stkError = $meta['stk_error'] ?? null;
            $lookupRef = (string) ($meta['payhero_reference'] ?? ($draft['checkout_request_id'] ?? ''));

            if ($lookupRef !== '' && $stkStatus !== 'failed') {
                $lastQueriedAt = isset($meta['stk_last_queried_at']) ? strtotime((string) $meta['stk_last_queried_at']) : 0;
                if ((now()->timestamp - $lastQueriedAt) >= 4) {
                    $gateway = PaymentGateway::where('code', 'payhero')->first();
                    $query = $this->payHeroService->queryTransactionStatus($lookupRef, $gateway, (float) ($draft['amount'] ?? 0));
                    $meta['stk_last_queried_at'] = now()->toDateTimeString();

                    if ($query['status'] === 'paid') {
                        $paidPass = $this->markPaidFromPayHeroPayload($reference, $query['raw'], $query['receipt']);

                        return response()->json([
                            'status' => 'paid',
                            'is_paid' => true,
                            'receipt' => $paidPass?->external_reference ?? $query['receipt'],
                            'redirect_url' => route('sod.unlock', $reference),
                        ]);
                    }

                    if ($query['status'] === 'failed') {
                        $stkStatus = 'failed';
                        $stkError = $query['message'] ?: 'M-Pesa payment was cancelled or failed.';
                        $meta['stk_status'] = 'failed';
                        $meta['stk_error'] = $stkError;
                    }

                    $draft['metadata'] = $meta;
                    Cache::put($draftKey, $draft, now()->addHours(12));
                }
            }

            return response()->json([
                'status' => $stkStatus === 'failed' ? 'failed' : 'pending',
                'is_paid' => false,
                'error' => $stkError,
                'message' => $meta['stk_message'] ?? null,
            ]);
        }

        if (! $pass) {
            return response()->json([
                'status' => 'failed',
                'is_paid' => false,
                'error' => 'Checkout session expired. Please try again.',
            ], 404);
        }

        $meta = $pass->metadata ?? [];
        $stkStatus = $meta['stk_status'] ?? 'pending';
        $stkError = $meta['stk_error'] ?? null;

        if (
            $pass->status === 'pending'
            && in_array($pass->gateway_code, ['mpesa', 'payhero'], true)
            && filled($pass->checkout_request_id)
            && $stkStatus !== 'failed'
        ) {
            $lastQueriedAt = isset($meta['stk_last_queried_at']) ? strtotime((string) $meta['stk_last_queried_at']) : 0;
            if ((now()->timestamp - $lastQueriedAt) >= 5) {
                if ($pass->gateway_code === 'payhero') {
                    $query = $this->payHeroService->queryTransactionStatus((string) $pass->checkout_request_id, $pass->paymentGateway, (float) $pass->amount);
                } else {
                    $query = $this->mpesaService->queryCheckoutStkStatus((string) $pass->checkout_request_id);
                }
                $meta['stk_last_queried_at'] = now()->toDateTimeString();

                if ($query['status'] === 'paid') {
                    $meta['stk_status'] = 'paid';
                    $meta['stk_error'] = null;
                    $pass->update(['metadata' => $meta]);

                    if ($pass->gateway_code === 'payhero') {
                        $this->markPaidFromPayHeroPayload($pass->order_reference, $query['raw'] ?? [], $query['receipt'] ?? null);
                    } else {
                        $receipt = $pass->external_reference ?: ('MPESA-'.strtoupper(substr((string) $pass->checkout_request_id, -8)));
                        $this->markPaidFromMpesa($pass, $receipt);
                    }

                    return response()->json([
                        'status' => 'paid',
                        'is_paid' => true,
                        'receipt' => $pass->fresh()->external_reference,
                        'redirect_url' => route('sod.unlock', $pass->order_reference),
                    ]);
                }

                if ($query['status'] === 'failed') {
                    $stkStatus = 'failed';
                    $stkError = ($query['result_desc'] ?? ($query['message'] ?? null)) ?: 'M-Pesa payment was cancelled or failed.';
                    $meta['stk_status'] = 'failed';
                    $meta['stk_result_code'] = $query['result_code'] ?? null;
                    $meta['stk_error'] = $stkError;
                }

                $pass->update(['metadata' => $meta]);
            }
        }

        return response()->json([
            'status' => $stkStatus === 'failed' ? 'failed' : $pass->status,
            'is_paid' => false,
            'error' => $stkError,
            'message' => $meta['stk_message'] ?? null,
        ]);
    }

    /**
     * Create/confirm a paid SOD pass from a PayHero callback or status verification (no pending DB row required).
     *
     * @param  array<string, mixed>  $sourceData
     */
    public function markPaidFromPayHeroPayload(string $reference, array $sourceData = [], ?string $receipt = null): ?StreamAccessPass
    {
        $pass = $this->createPassFromDraftOrPayload($reference, 'payhero', $sourceData);
        if (! $pass) {
            return null;
        }

        $pass->loadMissing('liveStream');
        $stream = $pass->liveStream;
        if (! $stream || $pass->status === 'revoked') {
            return null;
        }

        $resolvedReceipt = trim((string) ($receipt
            ?? ($sourceData['receipt_number'] ?? null)
            ?? ($sourceData['provider_reference'] ?? null)
            ?? ($sourceData['third_party_reference'] ?? null)
            ?? ('PH-'.strtoupper(substr(md5($reference), 0, 8)))));

        $shouldNotify = false;

        DB::transaction(function () use ($pass, $stream, $sourceData, $resolvedReceipt, &$shouldNotify): void {
            /** @var StreamAccessPass $lockedPass */
            $lockedPass = StreamAccessPass::whereKey($pass->id)->lockForUpdate()->firstOrFail();

            if ($lockedPass->status === 'revoked') {
                return;
            }

            $meta = is_array($lockedPass->metadata) ? $lockedPass->metadata : [];
            $meta['payment_details'] = array_merge(
                is_array($meta['payment_details'] ?? null) ? $meta['payment_details'] : [],
                PayHeroService::buildPaymentDetails($sourceData, $meta['stk_phone'] ?? $lockedPass->buyer_phone, $resolvedReceipt)
            );
            $meta['stk_status'] = 'paid';
            $meta['stk_error'] = null;

            $wasPaid = $lockedPass->status === 'paid';
            $defaultExpiry = $stream->defaultPassExpiresAt();
            $expiresAt = ($lockedPass->expires_at && $lockedPass->expires_at->greaterThan($defaultExpiry))
                ? $lockedPass->expires_at
                : $defaultExpiry;

            $lockedPass->update([
                'status' => 'paid',
                'paid_at' => $lockedPass->paid_at ?? now(),
                'external_reference' => $lockedPass->external_reference ?: $resolvedReceipt,
                'expires_at' => $expiresAt,
                'metadata' => $meta,
            ]);

            $shouldNotify = ! $wasPaid && ! $lockedPass->isFreePass();
        });

        Cache::forget(self::pendingDraftCacheKey($reference));

        $fresh = $pass->fresh();
        if ($shouldNotify && $fresh) {
            $this->sendConfirmationNotifications($fresh);
        }

        return $fresh;
    }

    /**
     * Mark a pending SOD pass paid from an M-Pesa callback or STK query and dispatch SMS/Email once.
     */
    public function markPaidFromMpesa(StreamAccessPass $pass, string $receipt): StreamAccessPass
    {
        $pass->loadMissing('liveStream');
        $wasAlreadyPaid = $pass->status === 'paid';

        $defaultExpiry = $pass->liveStream?->defaultPassExpiresAt() ?? now()->addDay();
        $expiresAt = ($pass->expires_at && $pass->expires_at->greaterThan($defaultExpiry))
            ? $pass->expires_at
            : $defaultExpiry;

        $meta = is_array($pass->metadata) ? $pass->metadata : [];
        $meta['payment_details'] = array_merge(
            is_array($meta['payment_details'] ?? null) ? $meta['payment_details'] : [],
            [
                'provider' => 'mpesa',
                'channel' => 'mobile_money',
                'method_label' => 'M-Pesa STK Push',
                'bank' => 'M-PESA',
                'receipt_number' => $receipt,
                'mobile_money_number' => $meta['stk_phone'] ?? $pass->buyer_phone,
                'gateway_status' => 'success',
                'gateway_response' => 'Confirmed via M-Pesa Daraja',
                'paid_at' => ($pass->paid_at ?? now())->toDateTimeString(),
                'synced_at' => now()->toDateTimeString(),
            ]
        );

        $pass->update([
            'status' => 'paid',
            'paid_at' => $pass->paid_at ?? now(),
            'external_reference' => $receipt,
            'expires_at' => $expiresAt,
            'metadata' => $meta,
        ]);

        if (! $wasAlreadyPaid) {
            $this->sendConfirmationNotifications($pass);
        }

        return $pass->fresh();
    }

    /**
     * Bind a server-confirmed M-Pesa / PayHero paid pass to the buyer's current browser/device and unlock playback.
     */
    public function unlock(Request $request, string $reference): RedirectResponse
    {
        $pass = StreamAccessPass::with('liveStream')->where('order_reference', $reference)->first();
        if (! $pass) {
            $draft = Cache::get(self::pendingDraftCacheKey($reference));
            $streamSlug = is_array($draft) ? LiveStream::whereKey((int) ($draft['live_stream_id'] ?? 0))->value('slug') : null;
            if ($streamSlug) {
                return redirect()->route('sod.checkout', $reference)
                    ->with('error', 'Payment has not been confirmed yet. Please complete the M-Pesa prompt on your phone.');
            }

            return redirect()->route('live.index')->with('error', 'Stream pass order could not be found.');
        }

        if ($pass->status === 'revoked') {
            return redirect()->route('sod.show', $pass->liveStream->slug)
                ->with('error', 'This stream pass has been revoked by the administrator.');
        }

        if ($pass->status !== 'paid') {
            return redirect()->route('sod.checkout', $pass->order_reference)
                ->with('error', 'Payment has not been confirmed yet. Please complete the M-Pesa prompt on your phone.');
        }

        // If already bound to a device, only allow that same device
        if ($pass->device_fingerprint_hash !== null) {
            $cookieKey = $request->cookie(StreamAccessPass::deviceCookieName($pass->live_stream_id));
            if ($pass->matchesDeviceKey($cookieKey)) {
                return redirect()->route('sod.show', $pass->liveStream->slug);
            }

            return redirect()->route('sod.show', $pass->liveStream->slug)
                ->with('error', 'This stream pass is already locked to another device and cannot be shared. Please purchase your own pass to watch.');
        }

        return $this->bindPassToCurrentDeviceAndRedirect(
            $request,
            $pass,
            $pass->external_reference ?: $pass->order_reference
        );
    }

    /**
     * Verify Paystack/Flutterwave return callback, bind pass to buyer's device, and unlock playback.
     */
    public function callback(Request $request, string $gateway): RedirectResponse
    {
        $reference = (string) ($request->query('reference')
            ?? $request->query('trxref')
            ?? $request->query('tx_ref')
            ?? $request->query('order')
            ?? '');

        $pass = $reference !== ''
            ? StreamAccessPass::with('liveStream')->where('order_reference', $reference)->first()
            : null;
        $draft = $reference !== '' ? Cache::get(self::pendingDraftCacheKey($reference)) : null;

        if (! $pass && ! is_array($draft)) {
            return redirect()->route('live.index')->with('error', 'Stream pass order could not be found.');
        }

        if ($pass?->status === 'revoked') {
            return redirect()->route('sod.show', $pass->liveStream->slug)
                ->with('error', 'This stream pass has been revoked by the administrator.');
        }

        // Prevent link-sharing replay if pass was already bound to another device
        if ($pass && $pass->isPaidAndActive() && $pass->device_fingerprint_hash !== null) {
            $cookieKey = $request->cookie(StreamAccessPass::deviceCookieName($pass->live_stream_id));
            if ($pass->matchesDeviceKey($cookieKey)) {
                return redirect()->route('sod.show', $pass->liveStream->slug);
            }

            return redirect()->route('sod.show', $pass->liveStream->slug)
                ->with('error', 'This stream pass is already locked to another device and cannot be shared. Please purchase your own pass to watch.');
        }

        $gw = PaymentGateway::where('code', $gateway)->first();
        $verified = false;
        $txData = null;

        // If a webhook already confirmed payment while browser was redirecting, unlock immediately
        if ($pass && $pass->isPaidAndActive() && $pass->device_fingerprint_hash === null) {
            $verified = true;
        }

        if ($gw && $gateway === 'paystack') {
            $txData = $this->gatewayService->verifyPaystackTransaction($reference, $gw);
            if ($txData !== null) {
                $verified = true;
            }
        } elseif ($gw && $gateway === 'flutterwave') {
            $txId = (string) ($request->query('transaction_id') ?? '');
            $txData = $txId !== '' ? $this->gatewayService->verifyFlutterwaveTransaction($txId, $gw) : null;
            $verified = $txData !== null;
        }

        if (! $verified) {
            if ($pass) {
                return redirect()->route('sod.checkout', $pass->order_reference)
                    ->with('error', 'Payment could not be verified yet. Reference: '.$pass->order_reference);
            }

            $streamSlug = LiveStream::whereKey((int) ($draft['live_stream_id'] ?? 0))->value('slug');
            if ($streamSlug) {
                return redirect()->route('sod.show', $streamSlug)
                    ->with('error', 'Payment was not completed or cancelled. Please complete checkout to watch.');
            }

            return redirect()->route('live.index')->with('error', 'Payment was not completed.');
        }

        if (! $pass) {
            $pass = $this->createPassFromDraftOrPayload($reference, $gateway, is_array($txData) ? $txData : []);
            if (! $pass) {
                return redirect()->route('live.index')->with('error', 'Unable to restore stream details after payment verification.');
            }
        }

        if ($gateway === 'paystack' && is_array($txData)) {
            $this->applyPaystackTransactionData($pass, $txData);
        } elseif ($gateway === 'flutterwave' && is_array($txData)) {
            $txId = (string) ($request->query('transaction_id') ?? '');
            $meta = is_array($pass->metadata) ? $pass->metadata : [];
            $meta['payment_details'] = array_filter([
                'provider' => 'flutterwave',
                'channel' => strtolower((string) ($txData['payment_type'] ?? 'card')),
                'method_label' => ucwords(str_replace('_', ' ', (string) ($txData['payment_type'] ?? 'Flutterwave'))),
                'gateway_status' => $txData['status'] ?? 'successful',
                'gateway_response' => $txData['processor_response'] ?? null,
                'transaction_id' => isset($txData['id']) ? (string) $txData['id'] : $txId,
                'receipt_number' => $txData['flw_ref'] ?? $reference,
                'brand' => data_get($txData, 'card.type'),
                'last4' => data_get($txData, 'card.last_4digits'),
                'bank' => data_get($txData, 'card.issuer'),
                'customer_email' => data_get($txData, 'customer.email'),
                'customer_phone' => data_get($txData, 'customer.phone_number'),
                'fees' => isset($txData['app_fee']) ? (float) $txData['app_fee'] : null,
                'synced_at' => now()->toDateTimeString(),
            ], fn (mixed $v): bool => $v !== null && $v !== '');
            $pass->update(['metadata' => $meta]);
        }

        Cache::forget(self::pendingDraftCacheKey($reference));

        return $this->bindPassToCurrentDeviceAndRedirect($request, $pass, $reference);
    }

    /**
     * Confirm a manual/test SOD checkout and bind the pass to this exact device.
     */
    public function complete(Request $request, StreamAccessPass $pass): RedirectResponse
    {
        $pass->load('liveStream');

        if ($pass->status === 'revoked') {
            return redirect()->route('sod.show', $pass->liveStream->slug)
                ->with('error', 'This stream pass has been revoked by the administrator.');
        }

        if ($pass->isPaidAndActive() && $pass->device_fingerprint_hash !== null) {
            $cookieKey = $request->cookie(StreamAccessPass::deviceCookieName($pass->live_stream_id));
            if (! $pass->matchesDeviceKey($cookieKey)) {
                return redirect()->route('sod.show', $pass->liveStream->slug)
                    ->with('error', 'This stream pass is already bound to another device and cannot be shared.');
            }

            return redirect()->route('sod.show', $pass->liveStream->slug);
        }

        $gateway = PaymentGateway::where('code', $pass->gateway_code)->first();
        $isLiveMpesa = $pass->gateway_code === 'mpesa' && MpesaService::isCheckoutConfigured();
        $isLiveExternalGateway = $gateway && ! $gateway->is_test_mode && filled($gateway->secret_key);

        if ($isLiveMpesa || $isLiveExternalGateway) {
            app(SecurityShieldService::class)->logAttackAndBan(
                request: $request,
                attackType: 'payment_tampering',
                severity: 'critical',
                payloadSnippet: "SOD pass manual complete bypass attempt: {$pass->order_reference}",
                reason: 'Unauthorized manual completion attempt on live SOD stream pass.'
            );

            abort(403, 'Live payments must be verified automatically by the payment gateway.');
        }

        $validated = $request->validate([
            'external_reference' => ['nullable', 'string', 'max:120'],
        ]);

        return $this->bindPassToCurrentDeviceAndRedirect(
            $request,
            $pass,
            $validated['external_reference'] ?? ('SOD-'.strtoupper(substr(md5($pass->order_reference), 0, 8)))
        );
    }

    /**
     * Live heartbeat endpoint to verify the viewer's device pass is still authorized.
     */
    public function heartbeat(Request $request, LiveStream $liveStream): JsonResponse
    {
        $isLivePlayable = $liveStream->status === 'live' && ! $liveStream->isBlankFeed();

        if (auth()->check() && auth()->user()->canAccessAdmin()) {
            return response()->json([
                'authorized' => true,
                'status' => $liveStream->status,
                'is_live' => $isLivePlayable,
            ]);
        }

        $pass = $this->resolveAuthorizedPass($request, $liveStream);

        if (! $pass) {
            return response()->json([
                'authorized' => false,
                'status' => $liveStream->status,
                'is_live' => $isLivePlayable,
            ], 403);
        }

        $this->recordWatchTelemetry($request, $pass);

        return response()->json([
            'authorized' => true,
            'status' => $liveStream->status,
            'is_live' => $isLivePlayable,
        ]);
    }

    /**
     * Re-issue the HttpOnly device cookie from the same browser's localStorage device key
     * (ensures paid access persists across user login/logout or session invalidation on the same device).
     */
    public function syncDevice(Request $request, LiveStream $liveStream): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'device_key' => ['required', 'string', 'min:16', 'max:128', 'regex:/^[A-Za-z0-9_-]+$/'],
        ]);

        if ($validator->fails()) {
            return response()->json(['restored' => false], 403);
        }

        $deviceKey = (string) $validator->validated()['device_key'];

        $hash = hash('sha256', $deviceKey);

        $pass = StreamAccessPass::where('live_stream_id', $liveStream->id)
            ->where('status', 'paid')
            ->where('device_fingerprint_hash', $hash)
            ->first();

        $pricing = $liveStream->resolveSodPricing($this->geoLocationService->resolveCountryCode($request, false));

        if (! $pass || ! $pass->isValidForStreamPricing($pricing)) {
            return response()->json(['restored' => false], 403);
        }

        $expiresAt = $pass->expires_at ?? $liveStream->defaultPassExpiresAt();
        $cookieMinutes = max(60 * 24, (int) now()->diffInMinutes($expiresAt, false) + 120);
        $cookie = Cookie::make(
            name: StreamAccessPass::deviceCookieName($liveStream->id),
            value: $deviceKey,
            minutes: $cookieMinutes,
            path: '/',
            domain: config('session.domain'),
            secure: $request->isSecure(),
            httpOnly: true,
            raw: false,
            sameSite: 'lax'
        );

        $this->recordWatchTelemetry($request, $pass);

        return response()->json(['restored' => true])->withCookie($cookie);
    }

    /**
     * Claim and stream an admin-issued single-device SOD share link.
     * Atomically binds playback to the first real browser/device that opens it and blocks any additional device.
     */
    public function claimSharedPass(Request $request, string $token): View|RedirectResponse|Response
    {
        $pass = StreamAccessPass::with('liveStream')
            ->where('access_token', $token)
            ->firstOrFail();

        abort_unless($pass->isAdminShareLink(), 404);

        $liveStream = $pass->liveStream;

        if (! $liveStream || ! $liveStream->is_sod || ! $liveStream->is_active) {
            abort(404);
        }

        // Prevent WhatsApp / Facebook / link-preview bots from consuming the 1-device lock
        if ($request->isMethod('head') || $this->isLinkPreviewCrawler($request)) {
            return $this->previewCrawlerResponse($liveStream, $request);
        }

        $cookieName = StreamAccessPass::deviceCookieName($liveStream->id);
        $existingCookieKey = $request->cookie($cookieName);
        $plainCookieKey = is_string($existingCookieKey) && $existingCookieKey !== '' ? $existingCookieKey : null;

        $clientIp = $this->geoLocationService->resolveClientIp($request) ?? $request->ip();
        $countryCode = $this->geoLocationService->resolveCountryCode($request);

        /** @var array{allowed: bool, reason: string, device_key: ?string, expires_at: ?Carbon} $result */
        $result = DB::transaction(function () use ($pass, $plainCookieKey, $request, $clientIp, $countryCode): array {
            /** @var StreamAccessPass $lockedPass */
            $lockedPass = StreamAccessPass::whereKey($pass->id)->lockForUpdate()->firstOrFail();

            if ($lockedPass->status !== 'paid') {
                return [
                    'allowed' => false,
                    'reason' => 'revoked',
                    'device_key' => null,
                    'expires_at' => $lockedPass->expires_at,
                ];
            }

            if ($lockedPass->expires_at && $lockedPass->expires_at->isPast()) {
                return [
                    'allowed' => false,
                    'reason' => 'expired',
                    'device_key' => null,
                    'expires_at' => $lockedPass->expires_at,
                ];
            }

            $meta = is_array($lockedPass->metadata) ? $lockedPass->metadata : [];

            if (filled($lockedPass->device_fingerprint_hash)) {
                if ($lockedPass->matchesDeviceKey($plainCookieKey)) {
                    $meta['watch_ip'] = $clientIp;
                    $meta['watch_country'] = strtoupper($countryCode);
                    $meta['watch_user_agent'] = Str::limit((string) $request->userAgent(), 220);
                    $meta['first_watched_at'] = $meta['first_watched_at'] ?? now()->toDateTimeString();
                    $meta['watch_pings'] = ((int) ($meta['watch_pings'] ?? 0)) + 1;

                    $lockedPass->update([
                        'active_session_id' => $request->session()->getId(),
                        'last_watched_at' => now(),
                        'metadata' => $meta,
                    ]);

                    return [
                        'allowed' => true,
                        'reason' => 'matched',
                        'device_key' => $plainCookieKey,
                        'expires_at' => $lockedPass->expires_at,
                    ];
                }

                // Multi-device access detected — refuse access and audit the blocked attempt
                $meta['multi_device_blocked_count'] = ((int) ($meta['multi_device_blocked_count'] ?? 0)) + 1;
                $meta['last_blocked_at'] = now()->toDateTimeString();
                $meta['last_blocked_ip'] = $clientIp;
                $meta['last_blocked_agent'] = Str::limit((string) $request->userAgent(), 220);

                $lockedPass->update(['metadata' => $meta]);

                return [
                    'allowed' => false,
                    'reason' => 'locked_to_other_device',
                    'device_key' => null,
                    'expires_at' => $lockedPass->expires_at,
                ];
            }

            // First real browser/device claiming this link — lock exclusively to this device
            $newDeviceKey = Str::random(64);
            $meta['device_bound_at'] = now()->toDateTimeString();
            $meta['device_bound_ip'] = $clientIp;
            $meta['device_bound_agent'] = Str::limit((string) $request->userAgent(), 220);
            $meta['watch_ip'] = $clientIp;
            $meta['watch_country'] = strtoupper($countryCode);
            $meta['watch_user_agent'] = Str::limit((string) $request->userAgent(), 220);
            $meta['first_watched_at'] = $meta['first_watched_at'] ?? now()->toDateTimeString();
            $meta['watch_pings'] = ((int) ($meta['watch_pings'] ?? 0)) + 1;

            $lockedPass->update([
                'device_fingerprint_hash' => hash('sha256', $newDeviceKey),
                'active_session_id' => $request->session()->getId(),
                'last_watched_at' => now(),
                'metadata' => $meta,
            ]);

            return [
                'allowed' => true,
                'reason' => 'newly_bound',
                'device_key' => $newDeviceKey,
                'expires_at' => $lockedPass->expires_at,
            ];
        });

        if (! $result['allowed']) {
            if ($result['reason'] === 'locked_to_other_device') {
                Log::warning('Blocked multi-device access attempt on admin shared SOD stream link', [
                    'live_stream_id' => $liveStream->id,
                    'order_reference' => $pass->order_reference,
                    'blocked_ip' => $clientIp,
                    'user_agent' => Str::limit((string) $request->userAgent(), 160),
                ]);
            }

            return response()
                ->view('live.sod-share-blocked', [
                    'liveStream' => $liveStream,
                    'pass' => $pass->fresh(),
                    'reason' => $result['reason'],
                    'navCategories' => Category::cachedNavCategories(),
                    'title' => $liveStream->title,
                ], 403)
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private')
                ->header('X-LiteSpeed-Cache-Control', 'no-cache');
        }

        $expiresAt = $result['expires_at'] ?? $liveStream->defaultPassExpiresAt();
        $cookieMinutes = max(60 * 24, (int) now()->diffInMinutes($expiresAt, false) + 120);
        $cookie = Cookie::make(
            name: $cookieName,
            value: (string) $result['device_key'],
            minutes: $cookieMinutes,
            path: '/',
            domain: config('session.domain'),
            secure: $request->isSecure(),
            httpOnly: true,
            raw: false,
            sameSite: 'lax'
        );

        $flashMessage = $liveStream->isScheduledUpcoming()
            ? 'Stream access confirmed for the scheduled broadcast.'
            : 'Stream unlocked. Enjoy the broadcast.';

        return redirect()
            ->route('sod.show', $liveStream->slug)
            ->withCookie($cookie)
            ->with('sod_device_key', $result['device_key'])
            ->with('success', $flashMessage);
    }

    /**
     * Detect messaging/social link-preview bots so pasting the invite URL on WhatsApp does not consume its 1-device lock.
     */
    protected function isLinkPreviewCrawler(Request $request): bool
    {
        $ua = strtolower((string) $request->userAgent());
        if ($ua === '') {
            return false;
        }

        foreach ([
            'whatsapp',
            'facebookexternalhit',
            'facebot',
            'twitterbot',
            'telegrambot',
            'slackbot',
            'discordbot',
            'linkedinbot',
            'applebot',
            'googlebot',
            'bingbot',
            'embedly',
            'skypeuripreview',
            'viber',
        ] as $botToken) {
            if (str_contains($ua, $botToken)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Render minimal Open Graph preview HTML for social link crawlers without binding the pass.
     */
    protected function previewCrawlerResponse(LiveStream $liveStream, Request $request): Response
    {
        $title = e($liveStream->title.' | Kisii TV Live');
        $description = e($liveStream->description ?: "Watch {$liveStream->title} live on Kisii TV Streaming On Demand.");
        $image = e($liveStream->posterUrl());
        $url = e($request->fullUrl());

        $html = "<!DOCTYPE html><html lang=\"en\"><head><meta charset=\"utf-8\"><title>{$title}</title>"
            .'<meta property="og:type" content="website">'
            ."<meta property=\"og:title\" content=\"{$title}\">"
            ."<meta property=\"og:description\" content=\"{$description}\">"
            ."<meta property=\"og:image\" content=\"{$image}\">"
            ."<meta property=\"og:url\" content=\"{$url}\">"
            ."</head><body><p>{$title}</p></body></html>";

        return response($html, 200)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
    }

    /**
     * Record active playback telemetry (last_watched_at, watch IP, location, device agent, ping count) for admin audit.
     */
    protected function recordWatchTelemetry(Request $request, StreamAccessPass $pass, ?string $resolvedCountry = null): void
    {
        $meta = is_array($pass->metadata) ? $pass->metadata : [];
        $currentIp = $this->geoLocationService->resolveClientIp($request) ?? $request->ip();
        $previousWatchIp = $meta['watch_ip'] ?? null;

        if ($resolvedCountry !== null && $resolvedCountry !== '') {
            $watchCountry = strtoupper($resolvedCountry);
        } elseif (blank($meta['watch_country'] ?? null) || ($currentIp && $currentIp !== $previousWatchIp)) {
            $watchCountry = $this->geoLocationService->resolveCountryCode($request, false);
        } else {
            $watchCountry = (string) $meta['watch_country'];
        }

        $meta['watch_ip'] = $currentIp;
        $meta['watch_country'] = $watchCountry;
        $meta['watch_user_agent'] = Str::limit((string) $request->userAgent(), 220);
        $meta['first_watched_at'] = $meta['first_watched_at'] ?? now()->toDateTimeString();
        $meta['watch_pings'] = ((int) ($meta['watch_pings'] ?? 0)) + 1;

        $pass->update([
            'last_watched_at' => now(),
            'metadata' => $meta,
        ]);
    }

    /**
     * Cache key for deferred Paystack/Flutterwave SOD checkout drafts prior to confirmed payment.
     */
    public static function pendingDraftCacheKey(string $reference): string
    {
        return 'sod_pending_checkout:'.$reference;
    }

    /**
     * Reconstruct and persist a StreamAccessPass from a cached checkout draft or verified Paystack payload.
     * Ensures unfinished Paystack/Flutterwave checkouts never clutter stream_access_passes until paid.
     *
     * @param  array<string, mixed>  $txData
     */
    public function createPassFromDraftOrPayload(
        string $reference,
        string $gatewayCode,
        array $txData = [],
        ?LiveStream $forcedStream = null
    ): ?StreamAccessPass {
        $existing = StreamAccessPass::with('liveStream')->where('order_reference', $reference)->first();
        if ($existing) {
            return $existing;
        }

        $draft = Cache::get(self::pendingDraftCacheKey($reference));
        $draftArr = is_array($draft) ? $draft : [];

        $metaFromGateway = is_array(data_get($txData, 'metadata')) ? (array) data_get($txData, 'metadata') : [];
        $streamId = (int) ($draftArr['live_stream_id'] ?? $metaFromGateway['live_stream_id'] ?? ($forcedStream?->id ?? 0));
        $stream = $forcedStream ?? ($streamId > 0 ? LiveStream::find($streamId) : null);

        if (! $stream || ! $stream->is_sod) {
            return null;
        }

        $gatewayId = $draftArr['payment_gateway_id'] ?? PaymentGateway::where('code', $gatewayCode)->value('id');
        $paidAmount = isset($txData['amount'])
            ? round($gatewayCode === 'paystack' ? ((float) $txData['amount']) / 100 : (float) $txData['amount'], 2)
            : null;
        $expectedAmount = isset($draftArr['amount']) ? (float) $draftArr['amount'] : ($paidAmount ?? (float) $stream->sod_price);

        if ($paidAmount !== null && $paidAmount + 0.01 < $expectedAmount) {
            return null;
        }

        $expiresAt = isset($draftArr['expires_at'])
            ? Carbon::parse((string) $draftArr['expires_at'])
            : $stream->defaultPassExpiresAt();

        $customerEmail = trim((string) ($draftArr['buyer_email'] ?? data_get($txData, 'customer.email', '')));
        if ($customerEmail !== '' && str_ends_with(strtolower($customerEmail), '@kisiitv.co.ke')) {
            $customerEmail = '';
        }

        $customerPhone = trim((string) ($draftArr['buyer_phone'] ?? ($metaFromGateway['buyer_phone'] ?? data_get($txData, 'customer.phone', ''))));
        if ($customerPhone !== '') {
            $customerPhone = $this->smsService->normalizePhone($customerPhone);
        }

        $customerName = trim((string) ($draftArr['buyer_name'] ?? ($metaFromGateway['buyer_name'] ?? (data_get($txData, 'customer.first_name', '').' '.data_get($txData, 'customer.last_name', '')))));

        $passMeta = is_array($draftArr['metadata'] ?? null) ? $draftArr['metadata'] : array_filter([
            'pricing_country' => $metaFromGateway['pricing_country'] ?? null,
            'is_international_pricing' => $metaFromGateway['is_international_pricing'] ?? null,
            'buyer_ip' => $txData['ip_address'] ?? null,
            'initiated_at' => now()->toDateTimeString(),
        ], fn (mixed $v): bool => $v !== null && $v !== '');

        return StreamAccessPass::create([
            'live_stream_id' => $stream->id,
            'user_id' => $draftArr['user_id'] ?? null,
            'payment_gateway_id' => $gatewayId,
            'gateway_code' => $draftArr['gateway_code'] ?? $gatewayCode,
            'order_reference' => $reference,
            'buyer_name' => $customerName !== '' ? $customerName : 'SOD Viewer',
            'buyer_email' => $customerEmail !== '' ? $customerEmail : null,
            'buyer_phone' => $customerPhone !== '' ? $customerPhone : null,
            'amount' => $paidAmount ?? $expectedAmount,
            'currency' => strtoupper((string) ($draftArr['currency'] ?? ($txData['currency'] ?? ($stream->sod_currency ?: 'KES')))),
            'status' => 'pending',
            'access_token' => $draftArr['access_token'] ?? StreamAccessPass::generateAccessToken(),
            'expires_at' => $expiresAt,
            'metadata' => $passMeta,
        ]);
    }

    /**
     * Settle a Paystack SOD order by reference (creating the pass from draft/metadata if not saved yet).
     *
     * @param  array<string, mixed>  $txData
     */
    public function markPaidFromPaystackReference(
        string $reference,
        array $txData,
        ?LiveStream $forcedStream = null
    ): bool {
        $pass = $this->createPassFromDraftOrPayload($reference, 'paystack', $txData, $forcedStream);
        if (! $pass) {
            return false;
        }

        Cache::forget(self::pendingDraftCacheKey($reference));

        return $this->markPaidFromPaystackPayload($pass, $txData);
    }

    /**
     * Extract and store Paystack customer + channel details onto a StreamAccessPass without double-notifying.
     *
     * @param  array<string, mixed>  $txData
     */
    public function applyPaystackTransactionData(StreamAccessPass $pass, array $txData): void
    {
        $extracted = $this->gatewayService->extractPaystackPaymentDetails($txData);
        $customerEmail = trim((string) data_get($txData, 'customer.email', ''));
        $customerPhone = trim((string) (data_get($txData, 'customer.phone') ?: ($extracted['mobile_money_number'] ?? '')));
        $customerName = trim((string) (data_get($txData, 'customer.first_name', '').' '.data_get($txData, 'customer.last_name', '')));
        $meta = is_array($pass->metadata) ? $pass->metadata : [];
        $meta['payment_details'] = $extracted;

        $updates = ['metadata' => $meta];

        if (blank($pass->buyer_email) && $customerEmail !== '' && ! str_ends_with(strtolower($customerEmail), '@kisiitv.co.ke')) {
            $updates['buyer_email'] = $customerEmail;
        }
        if (blank($pass->buyer_phone) && $customerPhone !== '') {
            $updates['buyer_phone'] = $this->smsService->normalizePhone($customerPhone);
        }
        if (($pass->buyer_name === 'SOD Viewer' || blank($pass->buyer_name)) && $customerName !== '') {
            $updates['buyer_name'] = $customerName;
        }

        $pass->update($updates);
    }

    /**
     * Mark a pending Paystack SOD pass as paid atomically from a webhook or batch sync (no device cookie required).
     *
     * @param  array<string, mixed>  $txData
     */
    public function markPaidFromPaystackPayload(StreamAccessPass $pass, array $txData): bool
    {
        $pass->loadMissing('liveStream');
        $stream = $pass->liveStream;
        if (! $stream || $pass->status === 'revoked') {
            return false;
        }

        $paidAmount = isset($txData['amount']) ? (((float) $txData['amount']) / 100) : null;
        if ($paidAmount !== null && $paidAmount + 0.01 < (float) $pass->amount) {
            return false;
        }

        $shouldNotify = false;

        DB::transaction(function () use ($pass, $stream, $txData, &$shouldNotify): void {
            /** @var StreamAccessPass $lockedPass */
            $lockedPass = StreamAccessPass::whereKey($pass->id)->lockForUpdate()->firstOrFail();

            if ($lockedPass->status === 'revoked') {
                return;
            }

            $this->applyPaystackTransactionData($lockedPass, $txData);

            if ($lockedPass->status === 'paid') {
                return;
            }

            $defaultExpiry = $stream->defaultPassExpiresAt();
            $expiresAt = ($lockedPass->expires_at && $lockedPass->expires_at->greaterThan($defaultExpiry))
                ? $lockedPass->expires_at
                : $defaultExpiry;

            $lockedPass->update([
                'status' => 'paid',
                'paid_at' => $lockedPass->paid_at ?? now(),
                'external_reference' => $lockedPass->external_reference ?: ($txData['reference'] ?? $lockedPass->order_reference),
                'expires_at' => $expiresAt,
            ]);

            $shouldNotify = ! $lockedPass->isFreePass();
        });

        if ($shouldNotify) {
            $this->sendConfirmationNotifications($pass->fresh());
        }

        return $shouldNotify;
    }

    /**
     * Bind a paid pass to the current browser via an HttpOnly signed cookie + SHA-256 fingerprint.
     * Sharing the URL with another device will NOT work because the cookie never leaves this browser.
     */
    protected function bindPassToCurrentDeviceAndRedirect(Request $request, StreamAccessPass $pass, string $externalRef): RedirectResponse
    {
        $pass->loadMissing('liveStream');
        $stream = $pass->liveStream;

        $defaultExpiry = $stream->defaultPassExpiresAt();
        $expiresAt = ($pass->expires_at && $pass->expires_at->greaterThan($defaultExpiry))
            ? $pass->expires_at
            : $defaultExpiry;

        $deviceKey = Str::random(64);
        $shouldNotify = false;

        DB::transaction(function () use ($request, $pass, $externalRef, $expiresAt, $deviceKey, &$shouldNotify): void {
            /** @var StreamAccessPass $lockedPass */
            $lockedPass = StreamAccessPass::whereKey($pass->id)->lockForUpdate()->firstOrFail();

            $wasAlreadyPaid = $lockedPass->status === 'paid';
            $lockedPass->update([
                'status' => 'paid',
                'paid_at' => $lockedPass->paid_at ?? now(),
                'external_reference' => $externalRef,
                'device_fingerprint_hash' => hash('sha256', $deviceKey),
                'active_session_id' => $request->session()->getId(),
                'last_watched_at' => now(),
                'expires_at' => $expiresAt,
            ]);

            $shouldNotify = ! $wasAlreadyPaid && ! $lockedPass->isFreePass();
        });

        $pass->refresh();
        $isFreeUnlock = $pass->isFreePass();

        if ($shouldNotify) {
            $this->sendConfirmationNotifications($pass);
        }

        $cookieName = StreamAccessPass::deviceCookieName($pass->live_stream_id);
        $cookieMinutes = max(60 * 24, (int) now()->diffInMinutes($expiresAt, false) + 120);
        $cookie = Cookie::make(
            name: $cookieName,
            value: $deviceKey,
            minutes: $cookieMinutes,
            path: '/',
            domain: config('session.domain'),
            secure: $request->isSecure(),
            httpOnly: true,
            raw: false,
            sameSite: 'lax'
        );

        if ($isFreeUnlock) {
            $message = $stream->isScheduledUpcoming()
                ? 'Stream access reserved on this device.'
                : 'Stream unlocked on this device.';
        } else {
            $message = $stream->isScheduledUpcoming()
                ? 'Payment confirmed! Your pass is reserved on this device and will stay valid through the event day.'
                : 'Payment confirmed! Your stream is unlocked on this device.';
        }

        return redirect()->route('sod.show', $stream->slug)
            ->withCookie($cookie)
            ->with('sod_device_key', $deviceKey)
            ->with('success', $message);
    }

    /**
     * Send confirmation SMS and Email to the buyer after SOD payment is confirmed.
     *
     * @return array{email: bool, sms: bool}
     */
    public function sendConfirmationNotifications(StreamAccessPass $pass): array
    {
        $pass->loadMissing('liveStream');
        $stream = $pass->liveStream;

        $emailSent = false;
        $smsSent = false;

        if (! $stream || $pass->status !== 'paid' || $pass->isFreePass()) {
            return ['email' => false, 'sms' => false];
        }

        // 1. Send confirmation email when an email address was provided
        try {
            if (filled($pass->buyer_email) && ! str_ends_with(strtolower($pass->buyer_email), '@guests.kisiitv.co.ke')) {
                Mail::to($pass->buyer_email)->send(new SodPassConfirmationMail($pass));
                $emailSent = true;
            }
        } catch (\Throwable $e) {
            Log::error('Failed sending SOD confirmation email', [
                'order_reference' => $pass->order_reference,
                'error' => $e->getMessage(),
            ]);
        }

        // 2. Send confirmation SMS when a phone number was provided
        try {
            if (filled($pass->buyer_phone)) {
                $amountText = ($pass->currency ?: 'KES').' '.number_format((float) $pass->amount, 0);
                $schedulePart = $stream->scheduled_at && ($stream->isScheduledUpcoming() || $stream->hasUpcomingCountdown())
                    ? ' Starts '.$stream->scheduled_at->timezone('Africa/Nairobi')->format('M j, Y g:i A').' EAT.'
                    : '';

                $smsText = "Kisii TV Stream Pass Confirmed! {$stream->title} ({$amountText}).{$schedulePart} "
                    ."Ref: {$pass->order_reference}. Watch on your device: {$stream->sodUrl()}";

                $smsSent = $this->smsService->send($pass->buyer_phone, $smsText);
            }
        } catch (\Throwable $e) {
            Log::error('Failed sending SOD confirmation SMS', [
                'order_reference' => $pass->order_reference,
                'error' => $e->getMessage(),
            ]);
        }

        return ['email' => $emailSent, 'sms' => $smsSent];
    }

    /**
     * Verify whether the current request holds a valid, device-bound paid pass for this stream.
     */
    protected function resolveAuthorizedPass(Request $request, LiveStream $liveStream): ?StreamAccessPass
    {
        $cookieKey = $request->cookie(StreamAccessPass::deviceCookieName($liveStream->id));

        if (! is_string($cookieKey) || $cookieKey === '') {
            return null;
        }

        $hash = hash('sha256', $cookieKey);

        $pass = StreamAccessPass::where('live_stream_id', $liveStream->id)
            ->where('status', 'paid')
            ->where('device_fingerprint_hash', $hash)
            ->first();

        $pricing = $liveStream->resolveSodPricing($this->geoLocationService->resolveCountryCode($request, false));

        if (! $pass || ! $pass->isValidForStreamPricing($pricing)) {
            return null;
        }

        return $pass;
    }
}
