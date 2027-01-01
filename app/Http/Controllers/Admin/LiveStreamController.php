<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SodStreamController;
use App\Models\Donation;
use App\Models\LiveStream;
use App\Models\PaymentGateway;
use App\Models\SiteSetting;
use App\Models\SodReportPin;
use App\Models\StreamAccessPass;
use App\Services\MpesaService;
use App\Services\PayHeroService;
use App\Services\PaymentGatewayService;
use App\Services\SmsService;
use App\Services\SodReportExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LiveStreamController extends Controller
{
    /**
     * Display the live stream management console.
     */
    public function index(): View
    {
        PaymentGateway::ensureDefaultsExist();

        $streams = LiveStream::with('creator')
            ->withCount([
                'donations' => fn ($q) => $q->where('gateway_code', '!=', 'payhero'),
                'completedDonations' => fn ($q) => $q->where('gateway_code', '!=', 'payhero'),
                'paidAccessPasses' => fn ($q) => $q->where('gateway_code', '!=', 'payhero'),
            ])
            ->withSum(['completedDonations' => fn ($q) => $q->where('gateway_code', '!=', 'payhero')], 'amount')
            ->withSum(['paidAccessPasses' => fn ($q) => $q->where('gateway_code', '!=', 'payhero')], 'amount')
            ->orderByDesc('is_active')
            ->orderByDesc('is_featured')
            ->orderByDesc('id')
            ->get();

        $liveCount = $streams->where('status', 'live')->where('is_active', true)->count();
        $scheduledCount = $streams->where('status', 'scheduled')->count();
        $totalDonationsRaised = (float) Donation::completed()->where('gateway_code', '!=', 'payhero')->sum('amount');
        $totalSodRevenue = (float) StreamAccessPass::where('status', 'paid')->where('gateway_code', '!=', 'payhero')->sum('amount');
        $globalDonationsEnabled = (bool) SiteSetting::get('live_donations_enabled', true);
        $activeGateways = PaymentGateway::active()->get();

        return view('admin.streams.index', compact(
            'streams',
            'liveCount',
            'scheduledCount',
            'totalDonationsRaised',
            'totalSodRevenue',
            'globalDonationsEnabled',
            'activeGateways'
        ));
    }

    /**
     * Store a new live stream supporting YouTube, Facebook, Twitch (JS Embed), or custom embed.
     */
    public function store(Request $request): RedirectResponse
    {
        $statusInput = (string) $request->input('status', 'live');
        $platformInput = (string) $request->input('platform', 'youtube');
        $noUrlNeeded = $statusInput === 'scheduled' || $platformInput === 'blank';
        $urlRequiredRule = $noUrlNeeded ? 'nullable' : 'required_without:embed_url';
        $embedRequiredRule = $noUrlNeeded ? 'nullable' : 'required_without:stream_url';

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:live_streams,slug'],
            'description' => ['nullable', 'string', 'max:2000'],
            'platform' => ['required', 'string', 'in:youtube,facebook,twitch,custom,blank'],
            'stream_url' => [$urlRequiredRule, 'nullable', 'string', 'max:5000'],
            'embed_url' => [$embedRequiredRule, 'nullable', 'string', 'max:5000'],
            'thumbnail' => ['nullable', 'string', 'max:500'],
            'poster' => ['nullable', 'image', 'max:5120'],
            'status' => ['nullable', 'string', 'in:scheduled,live,ended'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'is_sod' => ['nullable', 'boolean'],
            'sod_price' => ['nullable', 'numeric', 'min:0'],
            'sod_currency' => ['nullable', 'string', 'max:10'],
            'sod_international_price' => ['nullable', 'numeric', 'min:0'],
            'sod_international_currency' => ['nullable', 'string', 'max:10'],
            'serve_on_main_live' => ['nullable', 'boolean'],
            'promote_in_header' => ['nullable', 'boolean'],
            'donations_enabled' => ['nullable', 'boolean'],
            'donation_goal' => ['nullable', 'numeric', 'min:0'],
            'donation_call_to_action' => ['nullable', 'string', 'max:255'],
            'scheduled_at' => ['nullable', 'date'],
        ]);

        $slug = ! empty($validated['slug'])
            ? Str::slug($validated['slug'])
            : Str::slug($validated['title']);

        $baseSlug = $slug ?: 'live-stream';
        $counter = 1;
        while (LiveStream::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $platform = $validated['platform'];
        $rawStreamUrl = trim((string) ($validated['stream_url'] ?? ''));
        $rawEmbedUrl = trim((string) ($validated['embed_url'] ?? ''));

        if ($platform === 'blank') {
            $streamUrl = '';
            $embedUrl = '';
        } elseif ($platform === 'twitch') {
            $embedCode = $rawEmbedUrl !== '' ? $rawEmbedUrl : $rawStreamUrl;
            $streamUrl = $rawStreamUrl !== '' ? $rawStreamUrl : $embedCode;
            $embedUrl = $embedCode;
        } else {
            $streamUrl = $rawStreamUrl !== '' ? $rawStreamUrl : $rawEmbedUrl;
            $embedUrl = $rawEmbedUrl !== ''
                ? $rawEmbedUrl
                : ($streamUrl !== '' ? LiveStream::resolveEmbedUrl($platform, $streamUrl, $request->getHost()) : '');
        }

        $thumbnailPath = $this->uploadStreamPoster($request, $validated['thumbnail'] ?? null);

        $isSod = $request->boolean('is_sod', false);
        $serveOnMainLive = $isSod
            ? $request->boolean('serve_on_main_live', false)
            : true;
        $promoteInHeader = $isSod && ($request->has('promote_in_header')
            ? $request->boolean('promote_in_header')
            : true);

        if ($promoteInHeader) {
            LiveStream::where('promote_in_header', true)->update(['promote_in_header' => false]);
        }

        $serveToPublic = $request->has('is_active')
            ? $request->boolean('is_active')
            : true;

        $status = $validated['status'] ?? ($serveToPublic ? 'live' : 'scheduled');

        // Only replace the main /live broadcast when this stream is live and served on main /live
        if ($serveToPublic && $status === 'live' && $serveOnMainLive) {
            LiveStream::where('serve_on_main_live', true)->update([
                'is_active' => false,
                'is_featured' => false,
            ]);
        }

        $hasFutureSchedule = filled($validated['scheduled_at'] ?? null)
            && Carbon::parse((string) $validated['scheduled_at'])->isFuture();

        LiveStream::create([
            'title' => $validated['title'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'platform' => $platform,
            'stream_url' => $streamUrl,
            'embed_url' => $embedUrl,
            'thumbnail' => $thumbnailPath,
            'status' => $status,
            'is_active' => $serveToPublic,
            'is_featured' => $serveToPublic && $status === 'live' && $serveOnMainLive,
            'is_sod' => $isSod,
            'sod_price' => $isSod ? (float) ($validated['sod_price'] ?? 0) : 0,
            'sod_currency' => strtoupper((string) ($validated['sod_currency'] ?? 'KES')),
            'sod_international_price' => ($isSod && filled($validated['sod_international_price'] ?? null))
                ? (float) $validated['sod_international_price']
                : null,
            'sod_international_currency' => $isSod
                ? (strtoupper(trim((string) ($validated['sod_international_currency'] ?? 'USD'))) ?: 'USD')
                : 'USD',
            'serve_on_main_live' => $serveOnMainLive,
            'promote_in_header' => $promoteInHeader,
            'donations_enabled' => $isSod ? false : $request->boolean('donations_enabled', true),
            'donation_goal' => $validated['donation_goal'] ?? null,
            'donation_call_to_action' => $validated['donation_call_to_action'] ?? 'Support Kisii TV Live Coverage',
            'scheduled_at' => $validated['scheduled_at'] ?? null,
            'started_at' => ($status === 'live' && $platform !== 'blank' && ! $hasFutureSchedule) ? now() : null,
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('admin.streams.index')
            ->with('success', "Live stream '{$validated['title']}' saved and configured.");
    }

    /**
     * Update an existing live stream.
     */
    public function update(Request $request, LiveStream $liveStream): RedirectResponse
    {
        $statusInput = (string) $request->input('status', $liveStream->status ?: 'live');
        $platformInput = (string) $request->input('platform', $liveStream->platform ?: 'youtube');
        $noUrlNeeded = $statusInput === 'scheduled' || $platformInput === 'blank';
        $urlRequiredRule = $noUrlNeeded ? 'nullable' : 'required_without:embed_url';
        $embedRequiredRule = $noUrlNeeded ? 'nullable' : 'required_without:stream_url';

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'platform' => ['required', 'string', 'in:youtube,facebook,twitch,custom,blank'],
            'stream_url' => [$urlRequiredRule, 'nullable', 'string', 'max:5000'],
            'embed_url' => [$embedRequiredRule, 'nullable', 'string', 'max:5000'],
            'thumbnail' => ['nullable', 'string', 'max:500'],
            'poster' => ['nullable', 'image', 'max:5120'],
            'status' => ['nullable', 'string', 'in:scheduled,live,ended'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'is_sod' => ['nullable', 'boolean'],
            'sod_price' => ['nullable', 'numeric', 'min:0'],
            'sod_currency' => ['nullable', 'string', 'max:10'],
            'sod_international_price' => ['nullable', 'numeric', 'min:0'],
            'sod_international_currency' => ['nullable', 'string', 'max:10'],
            'serve_on_main_live' => ['nullable', 'boolean'],
            'promote_in_header' => ['nullable', 'boolean'],
            'donations_enabled' => ['nullable', 'boolean'],
            'donation_goal' => ['nullable', 'numeric', 'min:0'],
            'donation_call_to_action' => ['nullable', 'string', 'max:255'],
            'scheduled_at' => ['nullable', 'date'],
        ]);

        $platform = $validated['platform'];
        $rawStreamUrl = trim((string) ($validated['stream_url'] ?? ''));
        $rawEmbedUrl = trim((string) ($validated['embed_url'] ?? ''));

        if ($platform === 'blank') {
            $streamUrl = '';
            $embedUrl = '';
        } elseif ($platform === 'twitch') {
            $embedCode = $rawEmbedUrl !== '' ? $rawEmbedUrl : $rawStreamUrl;
            $streamUrl = $rawStreamUrl !== '' ? $rawStreamUrl : $embedCode;
            $embedUrl = $embedCode;
        } else {
            $streamUrl = $rawStreamUrl !== '' ? $rawStreamUrl : $rawEmbedUrl;
            $embedUrl = $rawEmbedUrl !== ''
                ? $rawEmbedUrl
                : ($streamUrl !== '' ? LiveStream::resolveEmbedUrl($platform, $streamUrl, $request->getHost()) : '');
        }

        $thumbnailPath = $liveStream->thumbnail;
        if ($request->hasFile('poster')) {
            $thumbnailPath = $this->uploadStreamPoster($request, $liveStream->thumbnail);
        } elseif (array_key_exists('thumbnail', $validated) && filled($validated['thumbnail'])) {
            $thumbnailPath = $validated['thumbnail'];
        }

        $isSod = $request->boolean('is_sod', false);
        $serveOnMainLive = $isSod
            ? $request->boolean('serve_on_main_live', false)
            : true;
        $promoteInHeader = $isSod && ($request->has('promote_in_header')
            ? $request->boolean('promote_in_header')
            : true);

        if ($promoteInHeader) {
            LiveStream::where('id', '!=', $liveStream->id)
                ->where('promote_in_header', true)
                ->update(['promote_in_header' => false]);
        }

        $serveToPublic = $request->boolean('is_active', false);
        $status = $validated['status'] ?? ($serveToPublic ? 'live' : 'ended');

        // Only replace the main /live broadcast when this stream is live and served on main /live
        if ($serveToPublic && $status === 'live' && $serveOnMainLive) {
            LiveStream::where('id', '!=', $liveStream->id)
                ->where('serve_on_main_live', true)
                ->update([
                    'is_active' => false,
                    'is_featured' => false,
                ]);
        }

        $hasFutureSchedule = filled($validated['scheduled_at'] ?? null)
            && Carbon::parse((string) $validated['scheduled_at'])->isFuture();
        $startedAt = $liveStream->started_at;
        $endedAt = $liveStream->ended_at;

        if ($status === 'scheduled' || $platform === 'blank' || $hasFutureSchedule) {
            $startedAt = null;
        } elseif ($status === 'live' && ! $startedAt) {
            $startedAt = now();
        } elseif ($status === 'ended' && ! $endedAt) {
            $endedAt = now();
        }

        $liveStream->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'platform' => $platform,
            'stream_url' => $streamUrl,
            'embed_url' => $embedUrl,
            'thumbnail' => $thumbnailPath,
            'status' => $status,
            'is_active' => $serveToPublic,
            'is_featured' => $serveToPublic && $status === 'live' && $serveOnMainLive,
            'is_sod' => $isSod,
            'sod_price' => $isSod ? (float) ($validated['sod_price'] ?? 0) : 0,
            'sod_currency' => strtoupper((string) ($validated['sod_currency'] ?? 'KES')),
            'sod_international_price' => ($isSod && filled($validated['sod_international_price'] ?? null))
                ? (float) $validated['sod_international_price']
                : null,
            'sod_international_currency' => $isSod
                ? (strtoupper(trim((string) ($validated['sod_international_currency'] ?? 'USD'))) ?: 'USD')
                : 'USD',
            'serve_on_main_live' => $serveOnMainLive,
            'promote_in_header' => $promoteInHeader,
            'donations_enabled' => $isSod ? false : $request->boolean('donations_enabled', false),
            'donation_goal' => $validated['donation_goal'] ?? null,
            'donation_call_to_action' => $validated['donation_call_to_action'] ?? $liveStream->donation_call_to_action,
            'scheduled_at' => $validated['scheduled_at'] ?? null,
            'started_at' => $startedAt,
            'ended_at' => $endedAt,
        ]);

        // Revoke stale free passes if payment has been (re)activated for this stream
        $liveStream->revokeFreePassesForPaidRegions();

        return redirect()->route('admin.streams.index')
            ->with('success', "Live stream '{$liveStream->title}' updated successfully.");
    }

    /**
     * Switch a scheduled stream to LIVE immediately (unlocks playback for pre-paid SOD holders).
     */
    public function goLiveNow(LiveStream $liveStream): RedirectResponse
    {
        if ($liveStream->serve_on_main_live) {
            LiveStream::where('id', '!=', $liveStream->id)
                ->where('serve_on_main_live', true)
                ->update([
                    'is_active' => false,
                    'is_featured' => false,
                ]);
        }

        $liveStream->update([
            'status' => 'live',
            'is_active' => true,
            'is_featured' => (bool) $liveStream->serve_on_main_live,
            'scheduled_at' => ($liveStream->scheduled_at && $liveStream->scheduled_at->isFuture()) ? now() : $liveStream->scheduled_at,
            'started_at' => $liveStream->started_at ?? now(),
            'ended_at' => null,
        ]);

        return redirect()->route('admin.streams.index')
            ->with('success', "Stream '{$liveStream->title}' is now LIVE! Paid subscribers can watch immediately.");
    }

    /**
     * Toggle promoting an SOD stream in the public site header banner.
     */
    public function toggleHeaderPromo(LiveStream $liveStream): RedirectResponse
    {
        if (! $liveStream->is_sod) {
            return redirect()->route('admin.streams.index')
                ->with('error', 'Only SOD (Streaming On Demand) streams can be promoted in the header banner.');
        }

        $nextState = ! $liveStream->promote_in_header;

        if ($nextState) {
            LiveStream::where('id', '!=', $liveStream->id)
                ->where('promote_in_header', true)
                ->update(['promote_in_header' => false]);
        }

        $liveStream->update(['promote_in_header' => $nextState]);

        $message = $nextState
            ? "SOD stream '{$liveStream->title}' is now promoted in the public site header."
            : "Header promotion disabled for '{$liveStream->title}'.";

        return redirect()->route('admin.streams.index')->with('success', $message);
    }

    /**
     * Toggle featuring this live/SOD stream in the homepage hero spotlight.
     */
    public function toggleHero(LiveStream $liveStream): RedirectResponse
    {
        $currentType = (string) SiteSetting::get('hero_spotlight_type', '');
        $currentId = (int) SiteSetting::get('hero_spotlight_id', 0);

        if ($currentType === 'stream' && $currentId === $liveStream->id) {
            SiteSetting::set('hero_spotlight_type', '', 'string', 'editorial', 'Homepage hero spotlight type');
            SiteSetting::set('hero_spotlight_id', '', 'string', 'editorial', 'Homepage hero spotlight record ID');

            return redirect()->back()
                ->with('success', "Removed '{$liveStream->title}' from the homepage hero section.");
        }

        SiteSetting::set('hero_spotlight_type', 'stream', 'string', 'editorial', 'Homepage hero spotlight type');
        SiteSetting::set('hero_spotlight_id', (string) $liveStream->id, 'string', 'editorial', 'Homepage hero spotlight record ID');

        return redirect()->back()
            ->with('success', "Stream '{$liveStream->title}' is now featured in the homepage hero section.");
    }

    /**
     * Toggle whether this stream is the single active broadcast served to the public.
     */
    public function toggleStatus(LiveStream $liveStream): RedirectResponse
    {
        $isCurrentlyServingPublic = $liveStream->is_active && $liveStream->status === 'live';

        if ($isCurrentlyServingPublic) {
            $liveStream->update([
                'status' => 'ended',
                'is_active' => false,
                'is_featured' => false,
                'ended_at' => now(),
            ]);

            return redirect()->route('admin.streams.index')
                ->with('success', "Stream '{$liveStream->title}' has been taken off the public site.");
        }

        LiveStream::activateOnly($liveStream);

        return redirect()->route('admin.streams.index')
            ->with('success', "Stream '{$liveStream->title}' is now the exclusive LIVE stream served to the public.");
    }

    /**
     * Explicitly set a stream (regular or SOD) as the primary default broadcast served on /live.
     */
    public function activatePublic(LiveStream $liveStream): RedirectResponse
    {
        LiveStream::activateOnly($liveStream);

        $label = $liveStream->is_sod
            ? "SOD stream '{$liveStream->title}' is now the DEFAULT primary stream served on /live."
            : "Stream '{$liveStream->title}' is now the DEFAULT primary stream served on /live.";

        return redirect()->route('admin.streams.index')->with('success', $label);
    }

    /**
     * Demote an SOD stream from default /live back to a standalone paid event link (/sod/{slug}).
     */
    public function setEventLinkOnly(LiveStream $liveStream): RedirectResponse
    {
        $liveStream->update([
            'serve_on_main_live' => false,
            'is_featured' => false,
            'is_active' => true,
        ]);

        return redirect()->route('admin.streams.index')
            ->with('success', "SOD stream '{$liveStream->title}' is now a standalone paid Event Link (removed from default /live).");
    }

    /**
     * Toggle whether donations are enabled for a specific live stream.
     */
    public function toggleDonations(LiveStream $liveStream): RedirectResponse
    {
        $liveStream->update([
            'donations_enabled' => ! $liveStream->donations_enabled,
        ]);

        $state = $liveStream->donations_enabled ? 'activated' : 'disabled';

        return redirect()->route('admin.streams.index')
            ->with('success', "Donations {$state} for live stream '{$liveStream->title}'.");
    }

    /**
     * Toggle global live stream donation module on or off.
     */
    public function toggleGlobalDonations(): RedirectResponse
    {
        $current = (bool) SiteSetting::get('live_donations_enabled', true);
        $next = ! $current;

        SiteSetting::set('live_donations_enabled', $next, 'boolean', 'editorial', 'Enable viewer donations on live streams');

        $label = $next ? 'activated' : 'disabled';

        return redirect()->back()
            ->with('success', "Global Live Stream Donation Module has been {$label}.");
    }

    /**
     * Display SOD subscribers and finance report for a specific SOD live stream link.
     */
    public function sodReport(Request $request, LiveStream $liveStream): View
    {
        $statusFilter = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        $allPasses = $liveStream->accessPasses()->get();
        $shareLinks = $allPasses->filter(fn (StreamAccessPass $pass): bool => $pass->isAdminShareLink())->sortByDesc('id')->values();
        $checkoutPasses = $allPasses->reject(fn (StreamAccessPass $pass): bool => $pass->isAdminShareLink() || $pass->gateway_code === 'payhero');

        $paidPasses = $checkoutPasses->where('status', 'paid');
        $pendingPasses = $checkoutPasses->where('status', 'pending');
        $revokedPasses = $checkoutPasses->where('status', 'revoked');

        $grossPaidRevenue = (float) $paidPasses->sum('amount');
        $pendingAmount = (float) $pendingPasses->sum('amount');
        $revokedAmount = (float) $revokedPasses->sum('amount');
        $activePaidPasses = $paidPasses->filter(fn (StreamAccessPass $pass): bool => $pass->isPaidAndActive());
        $activeSubscribersCount = $activePaidPasses->count();
        $boundDevicesCount = $activePaidPasses->filter(fn (StreamAccessPass $pass): bool => filled($pass->device_fingerprint_hash))->count();

        $liveCutoff = now()->subMinutes(2);
        $recentCutoff = now()->subMinutes(15);

        $watchingNowPasses = $checkoutPasses->filter(fn (StreamAccessPass $pass): bool => $pass->isWatchingNow(2));
        $watchingNowCount = $watchingNowPasses->count();
        $paidWatchingNowCount = $watchingNowPasses->filter(fn (StreamAccessPass $pass): bool => ! $pass->isFreePass())->count();
        $unpaidOrFreeWatchingCount = $watchingNowCount - $paidWatchingNowCount;
        $recentlyRevokedWatchingCount = $checkoutPasses
            ->filter(fn (StreamAccessPass $pass): bool => $pass->status === 'revoked'
                && $pass->last_watched_at !== null
                && $pass->last_watched_at->greaterThanOrEqualTo($liveCutoff))
            ->count();
        $watchedLast15mCount = $activePaidPasses->filter(fn (StreamAccessPass $pass): bool => $pass->last_watched_at !== null && $pass->last_watched_at->greaterThanOrEqualTo($recentCutoff))->count();
        $watchedEverCount = $activePaidPasses->filter(fn (StreamAccessPass $pass): bool => $pass->last_watched_at !== null)->count();
        $paymentCoveragePercent = $watchingNowCount > 0 ? round(($paidWatchingNowCount / $watchingNowCount) * 100, 1) : 100.0;
        $locationMismatchCount = $activePaidPasses->filter(fn (StreamAccessPass $pass): bool => (bool) ($pass->paymentDetails()['location_mismatch'] ?? false))->count();

        $totalAttempts = $checkoutPasses->count();
        $conversionRate = $totalAttempts > 0 ? round(($paidPasses->count() / $totalAttempts) * 100, 1) : 0.0;

        $locationAnalytics = $checkoutPasses
            ->groupBy(function (StreamAccessPass $pass): string {
                $details = $pass->paymentDetails();

                return (string) ($details['watch_country'] ?: ($details['pricing_country'] ?: 'KE'));
            })
            ->map(function ($group, string $code): array {
                $sampleDetails = $group->first()?->paymentDetails() ?? [];
                $paid = $group->where('status', 'paid');
                $revenueByCurrency = $paid
                    ->groupBy(fn (StreamAccessPass $p): string => strtoupper((string) ($p->currency ?: 'KES')))
                    ->map(fn ($curGroup, string $cur): string => $cur.' '.number_format((float) $curGroup->sum('amount'), 2))
                    ->values()
                    ->implode(' + ');

                return [
                    'country_code' => $code,
                    'country_label' => $sampleDetails['watch_country_label'] ?? $code,
                    'watching_now' => $group->filter(fn (StreamAccessPass $p): bool => $p->isWatchingNow(2))->count(),
                    'paid_active' => $paid->filter(fn (StreamAccessPass $p): bool => $p->isPaidAndActive() && ! $p->isFreePass())->count(),
                    'bound_devices' => $paid->filter(fn (StreamAccessPass $p): bool => filled($p->device_fingerprint_hash))->count(),
                    'pending_count' => $group->where('status', 'pending')->count(),
                    'revoked_count' => $group->where('status', 'revoked')->count(),
                    'revenue_label' => $revenueByCurrency !== '' ? $revenueByCurrency : '—',
                ];
            })
            ->sortByDesc('watching_now')
            ->sortByDesc('paid_active')
            ->values();

        $paidLocationCount = $locationAnalytics->filter(fn (array $loc): bool => $loc['paid_active'] > 0 || $loc['watching_now'] > 0)->count();

        $deviceAnalytics = $activePaidPasses
            ->groupBy(fn (StreamAccessPass $pass): string => (string) ($pass->paymentDetails()['device_summary'] ?: 'Not recorded'))
            ->map(function ($group, string $deviceLabel): array {
                return [
                    'device' => $deviceLabel,
                    'watching_now' => $group->filter(fn (StreamAccessPass $p): bool => $p->isWatchingNow(2))->count(),
                    'paid_count' => $group->filter(fn (StreamAccessPass $p): bool => ! $p->isFreePass())->count(),
                    'total_pings' => (int) $group->sum(fn (StreamAccessPass $p): int => (int) ($p->paymentDetails()['watch_pings'] ?? 0)),
                ];
            })
            ->sortByDesc('watching_now')
            ->sortByDesc('paid_count')
            ->values();

        $liveDevices = $checkoutPasses
            ->filter(fn (StreamAccessPass $pass): bool => $pass->last_watched_at !== null || filled($pass->device_fingerprint_hash))
            ->sortByDesc(fn (StreamAccessPass $pass): int => $pass->last_watched_at?->timestamp ?? ($pass->paid_at?->timestamp ?? $pass->id))
            ->take(20)
            ->values();

        $gatewayBreakdown = $checkoutPasses
            ->groupBy(fn (StreamAccessPass $pass): string => strtoupper((string) ($pass->gateway_code ?: 'DIRECT')))
            ->map(function ($group, string $gateway): array {
                $paid = $group->where('status', 'paid');

                return [
                    'gateway' => $gateway,
                    'total_count' => $group->count(),
                    'paid_count' => $paid->count(),
                    'pending_count' => $group->where('status', 'pending')->count(),
                    'revoked_count' => $group->where('status', 'revoked')->count(),
                    'paid_revenue' => (float) $paid->sum('amount'),
                ];
            })
            ->sortByDesc('paid_revenue')
            ->values();

        $dailyRevenue = $paidPasses
            ->groupBy(fn (StreamAccessPass $pass): string => ($pass->paid_at ?? $pass->created_at)?->timezone('Africa/Nairobi')->format('Y-m-d') ?? 'Unknown')
            ->map(fn ($group, string $date): array => [
                'date' => $date,
                'passes_count' => $group->count(),
                'revenue' => (float) $group->sum('amount'),
            ])
            ->sortByDesc('date')
            ->values();

        $nowSql = now()->toDateTimeString();

        $passesQuery = $liveStream->accessPasses()
            ->whereNotIn('gateway_code', [StreamAccessPass::GATEWAY_ADMIN_SHARE, 'payhero'])
            ->with(['user', 'paymentGateway'])
            ->orderByRaw(
                "CASE
                    WHEN status = 'paid' AND (expires_at IS NULL OR expires_at > ?) THEN 0
                    WHEN status = 'paid' THEN 1
                    WHEN status = 'pending' THEN 2
                    ELSE 3
                END ASC",
                [$nowSql]
            )
            ->orderByDesc('paid_at')
            ->orderByDesc('id');

        if ($statusFilter === 'paid') {
            $passesQuery->where('status', 'paid')
                ->where(function ($query): void {
                    $query->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                });
        } elseif ($statusFilter === 'watching') {
            $passesQuery->where('status', 'paid')
                ->where(function ($query): void {
                    $query->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                })
                ->whereNotNull('last_watched_at')
                ->where('last_watched_at', '>=', $liveCutoff);
        } elseif ($statusFilter === 'free_watching') {
            $passesQuery->where('status', 'paid')
                ->where('gateway_code', '!=', StreamAccessPass::GATEWAY_ADMIN_SHARE)
                ->where(function ($query): void {
                    $query->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                })
                ->whereNotNull('last_watched_at')
                ->where('last_watched_at', '>=', $liveCutoff)
                ->where(function ($query): void {
                    $query->where('gateway_code', 'free')
                        ->orWhere('amount', '<=', 0);
                });
        } elseif ($statusFilter === 'recently_revoked') {
            $passesQuery->where('status', 'revoked')
                ->whereNotNull('last_watched_at')
                ->where('last_watched_at', '>=', $liveCutoff);
        } elseif ($statusFilter === 'pending') {
            $passesQuery->where('status', 'pending');
        } elseif ($statusFilter === 'revoked') {
            $passesQuery->where('status', 'revoked');
        } elseif ($statusFilter === 'expired') {
            $passesQuery->where('status', 'paid')->whereNotNull('expires_at')->where('expires_at', '<=', now());
        }

        if ($search !== '') {
            $passesQuery->where(function ($query) use ($search): void {
                $query->where('buyer_name', 'like', "%{$search}%")
                    ->orWhere('buyer_phone', 'like', "%{$search}%")
                    ->orWhere('buyer_email', 'like', "%{$search}%")
                    ->orWhere('order_reference', 'like', "%{$search}%")
                    ->orWhere('external_reference', 'like', "%{$search}%");
            });
        }

        $passes = $passesQuery->paginate(25)->withQueryString();
        $reportPins = $liveStream->reportPins()->get();

        return view('admin.streams.sod-report', compact(
            'liveStream',
            'passes',
            'shareLinks',
            'reportPins',
            'statusFilter',
            'search',
            'grossPaidRevenue',
            'pendingAmount',
            'revokedAmount',
            'activeSubscribersCount',
            'boundDevicesCount',
            'watchingNowCount',
            'paidWatchingNowCount',
            'unpaidOrFreeWatchingCount',
            'recentlyRevokedWatchingCount',
            'watchedLast15mCount',
            'watchedEverCount',
            'paymentCoveragePercent',
            'locationMismatchCount',
            'locationAnalytics',
            'paidLocationCount',
            'deviceAnalytics',
            'liveDevices',
            'totalAttempts',
            'conversionRate',
            'paidPasses',
            'pendingPasses',
            'revokedPasses',
            'gatewayBreakdown',
            'dailyRevenue'
        ));
    }

    /**
     * Revoke or enable (restore) an SOD subscriber pass.
     */
    public function updateSodPassStatus(Request $request, LiveStream $liveStream, StreamAccessPass $pass): RedirectResponse
    {
        abort_unless($pass->live_stream_id === $liveStream->id, 404);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:paid,revoked'],
        ]);

        if ($validated['status'] === 'revoked') {
            $pass->update([
                'status' => 'revoked',
            ]);

            return redirect()->back()
                ->with('success', "Access revoked for subscriber {$pass->order_reference}.");
        }

        $defaultExpiry = $liveStream->defaultPassExpiresAt();
        $expiresAt = ($pass->expires_at && $pass->expires_at->greaterThan($defaultExpiry))
            ? $pass->expires_at
            : $defaultExpiry;

        $pass->update([
            'status' => 'paid',
            'paid_at' => $pass->paid_at ?? now(),
            'expires_at' => $expiresAt,
        ]);

        return redirect()->back()
            ->with('success', "Access enabled for subscriber {$pass->order_reference}.");
    }

    /**
     * Resend SOD confirmation SMS and Email to a paid subscriber.
     */
    public function resendSodPassConfirmation(LiveStream $liveStream, StreamAccessPass $pass, SodStreamController $sodController): RedirectResponse
    {
        abort_unless($pass->live_stream_id === $liveStream->id, 404);

        if ($pass->status !== 'paid' || $pass->isFreePass() || $pass->isAdminShareLink()) {
            return redirect()->back()
                ->with('error', "Confirmation emails and SMS passes are only sent for paid SOD orders ({$pass->order_reference}).");
        }

        $result = $sodController->sendConfirmationNotifications($pass);

        $channels = [];
        if ($result['email']) {
            $channels[] = 'Email';
        }
        if ($result['sms']) {
            $channels[] = 'SMS';
        }

        if (empty($channels)) {
            return redirect()->back()
                ->with('error', "Could not deliver confirmation for {$pass->order_reference} (verify buyer phone/email and SMS/SMTP settings).");
        }

        return redirect()->back()
            ->with('success', 'Confirmation resent via '.implode(' & ', $channels)." for {$pass->order_reference}.");
    }

    /**
     * Sync live payment details (M-Pesa / Card / Fees / Receipt) from the gateway API for a pass.
     */
    public function syncSodPassDetails(
        LiveStream $liveStream,
        StreamAccessPass $pass,
        PaymentGatewayService $gatewayService,
        MpesaService $mpesaService,
        PayHeroService $payHeroService,
        SmsService $smsService
    ): RedirectResponse {
        abort_unless($pass->live_stream_id === $liveStream->id, 404);

        if ($pass->gateway_code === 'paystack') {
            $gateway = PaymentGateway::where('code', 'paystack')->first();
            if (! $gateway || blank($gateway->secret_key)) {
                return redirect()->back()
                    ->with('open_pass_id', $pass->id)
                    ->with('error', 'Paystack secret key is not configured to fetch transaction details.');
            }

            $txData = $gatewayService->fetchPaystackTransaction($pass->order_reference, $gateway);
            if ($txData === null) {
                return redirect()->back()
                    ->with('open_pass_id', $pass->id)
                    ->with('error', "No live Paystack record was returned for {$pass->order_reference} (checkout may not have been started on Paystack yet).");
            }

            $details = $gatewayService->extractPaystackPaymentDetails($txData);
            $meta = is_array($pass->metadata) ? $pass->metadata : [];
            $meta['payment_details'] = $details;

            $updates = ['metadata' => $meta];
            $customerEmail = trim((string) ($details['customer_email'] ?? ''));
            $customerPhone = trim((string) ($details['mobile_money_number'] ?? ($details['customer_phone'] ?? '')));
            $customerName = trim((string) (data_get($txData, 'customer.first_name', '').' '.data_get($txData, 'customer.last_name', '')));

            if (blank($pass->buyer_email) && $customerEmail !== '' && ! str_ends_with(strtolower($customerEmail), '@kisiitv.co.ke')) {
                $updates['buyer_email'] = $customerEmail;
            }
            if (blank($pass->buyer_phone) && $customerPhone !== '') {
                $updates['buyer_phone'] = $smsService->normalizePhone($customerPhone);
            }
            if (($pass->buyer_name === 'SOD Viewer' || blank($pass->buyer_name)) && $customerName !== '') {
                $updates['buyer_name'] = $customerName;
            }

            if (($details['gateway_status'] ?? null) === 'success' && $pass->status === 'pending') {
                $defaultExpiry = $liveStream->defaultPassExpiresAt();
                $updates['status'] = 'paid';
                $updates['paid_at'] = $pass->paid_at ?? now();
                $updates['external_reference'] = $pass->external_reference ?: ($details['receipt_number'] ?? $pass->order_reference);
                $updates['expires_at'] = ($pass->expires_at && $pass->expires_at->greaterThan($defaultExpiry))
                    ? $pass->expires_at
                    : $defaultExpiry;
            }

            $pass->update($updates);

            return redirect()->back()
                ->with('open_pass_id', $pass->id)
                ->with('success', "Synced payment details from Paystack ({$details['method_label']}) for {$pass->order_reference}.");
        }

        if ($pass->gateway_code === 'mpesa' && filled($pass->checkout_request_id)) {
            $query = $mpesaService->queryCheckoutStkStatus((string) $pass->checkout_request_id);
            $meta = is_array($pass->metadata) ? $pass->metadata : [];
            $meta['payment_details'] = array_filter([
                'provider' => 'mpesa',
                'channel' => 'mobile_money',
                'method_label' => 'M-Pesa STK Push',
                'bank' => 'M-PESA',
                'transaction_id' => $pass->checkout_request_id,
                'receipt_number' => $pass->external_reference,
                'mobile_money_number' => $meta['stk_phone'] ?? $pass->buyer_phone,
                'gateway_status' => $query['paid'] ? 'success' : ($query['failed'] ? 'failed' : $pass->status),
                'gateway_response' => $query['message'] ?? null,
                'synced_at' => now()->toDateTimeString(),
            ], fn (mixed $v): bool => $v !== null && $v !== '');
            $pass->update(['metadata' => $meta]);

            return redirect()->back()
                ->with('open_pass_id', $pass->id)
                ->with('success', "Synced M-Pesa status for {$pass->order_reference}.");
        }

        if ($pass->gateway_code === 'payhero' && filled($pass->checkout_request_id)) {
            $gateway = $pass->paymentGateway ?? PaymentGateway::where('code', 'payhero')->first();
            $query = $payHeroService->queryTransactionStatus((string) $pass->checkout_request_id, $gateway);
            $meta = is_array($pass->metadata) ? $pass->metadata : [];
            $meta['payment_details'] = PayHeroService::buildPaymentDetails(
                array_merge($query['raw'] ?? [], ['gateway_response' => $query['message'] ?? null]),
                $meta['stk_phone'] ?? $pass->buyer_phone,
                $query['receipt'] ?? $pass->external_reference
            );
            $pass->update(['metadata' => $meta]);

            return redirect()->back()
                ->with('open_pass_id', $pass->id)
                ->with('success', "Synced PayHero status for {$pass->order_reference}.");
        }

        return redirect()->back()
            ->with('open_pass_id', $pass->id)
            ->with('error', 'Live gateway sync is currently supported for Paystack, PayHero, and M-Pesa STK transactions.');
    }

    /**
     * Manually flush any remaining free passes on a paid SOD stream.
     */
    public function flushFreePasses(LiveStream $liveStream): RedirectResponse
    {
        $revokedCount = $liveStream->revokeFreePassesForPaidRegions();

        $message = $revokedCount > 0
            ? "Flushed {$revokedCount} free access pass(es). Previous free viewers must now pay to watch."
            : 'No active free passes remain on this paid stream.';

        return redirect()->back()->with('success', $message);
    }

    /**
     * Enable or disable public code-protected & device-locked sharing for an SOD stream's finance report.
     */
    public function toggleSodReportShare(LiveStream $liveStream): RedirectResponse
    {
        $nextEnabled = ! $liveStream->report_share_enabled;

        $updates = [
            'report_share_enabled' => $nextEnabled,
        ];

        if ($nextEnabled) {
            if (blank($liveStream->report_share_token)) {
                $updates['report_share_token'] = LiveStream::generateReportShareToken();
            }

            $existingPins = $liveStream->reportPins()->get();
            if ($existingPins->isEmpty()) {
                $pinCode = filled($liveStream->report_auth_code)
                    ? (string) $liveStream->report_auth_code
                    : SodReportPin::generateUniquePinCode($liveStream->id);

                SodReportPin::create([
                    'live_stream_id' => $liveStream->id,
                    'label' => 'Primary PIN',
                    'pin_code' => $pinCode,
                    'is_active' => true,
                ]);
                $updates['report_auth_code'] = $pinCode;
            } elseif (blank($liveStream->report_auth_code)) {
                $updates['report_auth_code'] = $existingPins->first()->pin_code;
            }
        } else {
            // Clear bound devices when sharing is disabled so old sessions cannot linger
            $updates['report_device_fingerprint_hash'] = null;
            $updates['report_device_bound_at'] = null;
            $updates['report_device_bound_ip'] = null;
            $updates['report_device_bound_agent'] = null;

            $liveStream->reportPins()->update([
                'device_fingerprint_hash' => null,
                'device_bound_at' => null,
                'device_bound_ip' => null,
                'device_bound_agent' => null,
            ]);
        }

        $liveStream->update($updates);
        $liveStream->refresh();

        $message = $nextEnabled
            ? "Shareable SOD finance report enabled! 4-Digit Auth Code: {$liveStream->report_auth_code}"
            : 'Shareable SOD finance report link disabled.';

        return redirect()->back()->with('success', $message);
    }

    /**
     * Rotate the primary 4-digit authentication code and clear prior device locks.
     */
    public function regenerateSodReportCode(LiveStream $liveStream): RedirectResponse
    {
        $newCode = SodReportPin::generateUniquePinCode(
            $liveStream->id,
            array_filter([(string) $liveStream->report_auth_code])
        );

        $liveStream->update([
            'report_share_token' => $liveStream->report_share_token ?: LiveStream::generateReportShareToken(),
            'report_auth_code' => $newCode,
            'report_share_enabled' => true,
            'report_device_fingerprint_hash' => null,
            'report_device_bound_at' => null,
            'report_device_bound_ip' => null,
            'report_device_bound_agent' => null,
        ]);

        $primaryPin = $liveStream->reportPins()->first();
        if ($primaryPin) {
            $primaryPin->update([
                'pin_code' => $newCode,
                'is_active' => true,
                'device_fingerprint_hash' => null,
                'device_bound_at' => null,
                'device_bound_ip' => null,
                'device_bound_agent' => null,
            ]);
        } else {
            SodReportPin::create([
                'live_stream_id' => $liveStream->id,
                'label' => 'Primary PIN',
                'pin_code' => $newCode,
                'is_active' => true,
            ]);
        }

        return redirect()->back()
            ->with('success', "New 4-digit report authentication code generated: {$newCode} (previous device lock cleared).");
    }

    /**
     * Clear the current device locks on a shared SOD report without changing its 4-digit PINs.
     */
    public function resetSodReportDeviceLock(LiveStream $liveStream): RedirectResponse
    {
        $liveStream->update([
            'report_device_fingerprint_hash' => null,
            'report_device_bound_at' => null,
            'report_device_bound_ip' => null,
            'report_device_bound_agent' => null,
        ]);

        $liveStream->reportPins()->update([
            'device_fingerprint_hash' => null,
            'device_bound_at' => null,
            'device_bound_ip' => null,
            'device_bound_agent' => null,
        ]);

        return redirect()->back()
            ->with('success', 'All device locks reset. Each active 4-digit PIN can now be activated on a new device.');
    }

    /**
     * Generate one or multiple new 4-digit access PINs for the shared SOD report link.
     */
    public function storeSodReportPin(Request $request, LiveStream $liveStream): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:80'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $quantity = (int) ($validated['quantity'] ?? 1);
        $baseLabel = trim((string) ($validated['label'] ?? ''));

        if ($liveStream->reportPins()->count() === 0 && filled($liveStream->report_auth_code)) {
            SodReportPin::create([
                'live_stream_id' => $liveStream->id,
                'label' => 'Primary PIN',
                'pin_code' => (string) $liveStream->report_auth_code,
                'is_active' => true,
                'device_fingerprint_hash' => $liveStream->report_device_fingerprint_hash,
                'device_bound_at' => $liveStream->report_device_bound_at,
                'device_bound_ip' => $liveStream->report_device_bound_ip,
                'device_bound_agent' => $liveStream->report_device_bound_agent,
            ]);
        }

        $existingCount = $liveStream->reportPins()->count();
        $createdCodes = [];

        for ($i = 1; $i <= $quantity; $i++) {
            $code = SodReportPin::generateUniquePinCode($liveStream->id, $createdCodes);
            $label = $quantity > 1
                ? ($baseLabel !== '' ? "{$baseLabel} #{$i}" : 'Partner PIN #'.($existingCount + $i))
                : ($baseLabel !== '' ? $baseLabel : 'Partner PIN #'.($existingCount + 1));

            SodReportPin::create([
                'live_stream_id' => $liveStream->id,
                'label' => Str::limit($label, 80, ''),
                'pin_code' => $code,
                'is_active' => true,
            ]);

            $createdCodes[] = $code;
        }

        $liveStream->update([
            'report_share_token' => $liveStream->report_share_token ?: LiveStream::generateReportShareToken(),
            'report_auth_code' => $liveStream->report_auth_code ?: $createdCodes[0],
            'report_share_enabled' => true,
        ]);

        $countLabel = $quantity === 1 ? 'PIN generated' : "{$quantity} PINs generated";

        return redirect()->back()
            ->with('success', "{$countLabel}: ".implode(', ', $createdCodes));
    }

    /**
     * Enable or disable an individual SOD report access PIN.
     */
    public function toggleSodReportPin(LiveStream $liveStream, SodReportPin $pin): RedirectResponse
    {
        abort_unless($pin->live_stream_id === $liveStream->id, 404);

        $pin->update([
            'is_active' => ! $pin->is_active,
        ]);

        $statusLabel = $pin->is_active ? 'enabled' : 'disabled';

        return redirect()->back()
            ->with('success', "PIN {$pin->pin_code} has been {$statusLabel}.");
    }

    /**
     * Reset the device lock on a single SOD report PIN so it can be used on another device.
     */
    public function resetSodReportPinDeviceLock(LiveStream $liveStream, SodReportPin $pin): RedirectResponse
    {
        abort_unless($pin->live_stream_id === $liveStream->id, 404);

        $pin->update([
            'device_fingerprint_hash' => null,
            'device_bound_at' => null,
            'device_bound_ip' => null,
            'device_bound_agent' => null,
        ]);

        if ($liveStream->report_auth_code === $pin->pin_code) {
            $liveStream->update([
                'report_device_fingerprint_hash' => null,
                'report_device_bound_at' => null,
                'report_device_bound_ip' => null,
                'report_device_bound_agent' => null,
            ]);
        }

        return redirect()->back()
            ->with('success', "Device lock cleared for PIN {$pin->pin_code}.");
    }

    /**
     * Delete an individual SOD report access PIN.
     */
    public function destroySodReportPin(LiveStream $liveStream, SodReportPin $pin): RedirectResponse
    {
        abort_unless($pin->live_stream_id === $liveStream->id, 404);

        $deletedCode = $pin->pin_code;
        $pin->delete();

        $nextPin = $liveStream->activeReportPins()->first();
        if ($liveStream->report_auth_code === $deletedCode) {
            $liveStream->update([
                'report_auth_code' => $nextPin?->pin_code,
                'report_device_fingerprint_hash' => null,
                'report_device_bound_at' => null,
                'report_device_bound_ip' => null,
                'report_device_bound_agent' => null,
            ]);
        }

        return redirect()->back()
            ->with('success', "PIN {$deletedCode} removed.");
    }

    /**
     * Generate a special admin-shared single-device SOD stream link bound to the first viewer device.
     */
    public function storeSodShareLink(Request $request, LiveStream $liveStream): RedirectResponse
    {
        abort_unless($liveStream->is_sod, 404);

        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:120'],
            'validity' => ['nullable', 'in:default,24h,7d,30d'],
        ]);

        $validity = (string) ($validated['validity'] ?? 'default');
        $expiresAt = match ($validity) {
            '24h' => now()->addHours(24),
            '7d' => now()->addDays(7),
            '30d' => now()->addDays(30),
            default => $liveStream->defaultPassExpiresAt(),
        };

        $label = trim((string) ($validated['label'] ?? ''));

        $pass = StreamAccessPass::create([
            'live_stream_id' => $liveStream->id,
            'user_id' => auth()->id(),
            'gateway_code' => StreamAccessPass::GATEWAY_ADMIN_SHARE,
            'order_reference' => 'KTV-LNK-'.strtoupper(Str::random(8)),
            'external_reference' => 'ADMIN-SHARE',
            'buyer_name' => $label !== '' ? $label : 'Private Viewer',
            'amount' => 0,
            'currency' => $liveStream->sod_currency ?: 'KES',
            'status' => 'paid',
            'access_token' => StreamAccessPass::generateAccessToken(),
            'paid_at' => now(),
            'expires_at' => $expiresAt,
            'metadata' => [
                'share_type' => 'admin_device_link',
                'invited_by_user_id' => auth()->id(),
                'invited_by_name' => auth()->user()?->name,
                'validity_preset' => $validity,
                'multi_device_blocked_count' => 0,
            ],
        ]);

        return redirect()->back()
            ->with('success', "Private share link generated ({$pass->order_reference}).");
    }

    /**
     * Reset the device fingerprint lock on an admin-shared VIP stream link so a new 1st device can claim it.
     */
    public function resetSodShareLinkDeviceLock(LiveStream $liveStream, StreamAccessPass $pass): RedirectResponse
    {
        abort_unless($pass->live_stream_id === $liveStream->id && $pass->isAdminShareLink(), 404);

        $meta = is_array($pass->metadata) ? $pass->metadata : [];
        unset($meta['device_bound_at'], $meta['device_bound_ip'], $meta['device_bound_agent']);

        $pass->update([
            'device_fingerprint_hash' => null,
            'active_session_id' => null,
            'metadata' => $meta,
        ]);

        return redirect()->back()
            ->with('success', "Access lock reset for {$pass->order_reference}.");
    }

    /**
     * Permanently delete an admin-shared VIP stream link.
     */
    public function destroySodShareLink(LiveStream $liveStream, StreamAccessPass $pass): RedirectResponse
    {
        abort_unless($pass->live_stream_id === $liveStream->id && $pass->isAdminShareLink(), 404);

        $ref = $pass->order_reference;
        $pass->delete();

        return redirect()->back()
            ->with('success', "Share link {$ref} deleted.");
    }

    /**
     * Batch-reconcile pending Paystack passes against Paystack's latest 100 successful transactions in 1 API call.
     */
    public function syncPendingPaystack(
        LiveStream $liveStream,
        PaymentGatewayService $gatewayService,
        SodStreamController $sodController
    ): RedirectResponse {
        abort_unless($liveStream->is_sod, 404);

        $gateway = PaymentGateway::where('code', 'paystack')->first();
        if (! $gateway || blank($gateway->secret_key)) {
            return redirect()->back()->with('error', 'Paystack secret key is not configured.');
        }

        $transactions = $gatewayService->listSuccessfulPaystackTransactions($gateway, 100);
        if ($transactions === null) {
            return redirect()->back()->with('error', 'Could not reach Paystack API right now. Please try again shortly.');
        }

        $txByReference = [];
        foreach ($transactions as $tx) {
            $ref = trim((string) ($tx['reference'] ?? ''));
            if ($ref !== '' && ($tx['status'] ?? null) === 'success') {
                $txByReference[$ref] = $tx;
            }
        }

        $pendingRefs = $liveStream->accessPasses()
            ->where('status', 'pending')
            ->where('gateway_code', 'paystack')
            ->pluck('order_reference')
            ->flip()
            ->all();

        $confirmedCount = 0;
        foreach ($txByReference as $ref => $tx) {
            $metaType = data_get($tx, 'metadata.type');
            $metaStreamId = (int) data_get($tx, 'metadata.live_stream_id', 0);
            $belongsToStream = isset($pendingRefs[$ref])
                || ($metaType === 'sod_stream' && $metaStreamId === $liveStream->id);

            if ($belongsToStream && $sodController->markPaidFromPaystackReference($ref, $tx, $liveStream)) {
                $confirmedCount++;
            }
        }

        $message = $confirmedCount > 0
            ? "Synced with Paystack: {$confirmedCount} pending payment".($confirmedCount === 1 ? ' was' : 's were').' confirmed and marked Paid.'
            : 'Checked latest 100 successful Paystack transactions: no pending orders on this stream matched successful Paystack charges (those rows are abandoned checkouts before completing payment).';

        return redirect()->back()->with('success', $message);
    }

    /**
     * Export SOD subscribers and finance ledger for a given SOD stream as CSV.
     */
    public function exportSodReport(LiveStream $liveStream, SodReportExportService $exportService): StreamedResponse
    {
        return $exportService->downloadCsv($liveStream);
    }

    /**
     * Store an uploaded stream/event poster directly in public/uploads/streams (cPanel-safe, no symlink needed).
     */
    protected function uploadStreamPoster(Request $request, ?string $existing = null): ?string
    {
        if (! $request->hasFile('poster')) {
            return $existing;
        }

        $destinationPath = public_path('uploads/streams');
        if (! File::isDirectory($destinationPath)) {
            File::makeDirectory($destinationPath, 0755, true);
        }

        $file = $request->file('poster');
        $extension = $file->getClientOriginalExtension() ?: 'jpg';
        $fileName = 'poster_'.time().'_'.bin2hex(random_bytes(4)).'.'.$extension;
        $file->move($destinationPath, $fileName);

        return '/uploads/streams/'.$fileName;
    }

    /**
     * Delete a live stream.
     */
    public function destroy(LiveStream $liveStream): RedirectResponse
    {
        $title = $liveStream->title;
        $liveStream->delete();

        return redirect()->route('admin.streams.index')
            ->with('success', "Live stream '{$title}' deleted.");
    }
}
