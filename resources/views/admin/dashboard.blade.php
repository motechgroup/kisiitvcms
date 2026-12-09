@extends('layouts.admin')

@section('title', 'Super Administrator Command Center')
@section('page_title', 'Super Admin Overview')

@section('content')
<div class="space-y-6" x-data="{
    activeTab: '{{ $inReviewCount > 0 ? 'review' : 'published' }}',
    showQuickStoryModal: false,
    showBreakingModal: false
}">

    <!-- ======================================================== -->
    <!-- 1. EXECUTIVE HEADER & QUICK ACTIONS                      -->
    <!-- ======================================================== -->
    <div class="bg-white border border-neutral-200 border-t-4 border-t-[#141414] p-6">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2.5 text-[10px] font-bold uppercase tracking-[0.14em]">
                    <span class="bg-[#141414] text-white px-2.5 py-0.5">Super Administrator</span>
                    <span class="text-[#92400e]">Newsroom Command Center</span>
                    <span class="text-neutral-300 hidden sm:inline">&bull;</span>
                    <span class="text-neutral-500 font-mono font-semibold hidden sm:inline">{{ $systemInfo['server_time'] }}</span>
                </div>

                <h1 class="text-2xl sm:text-3xl font-black tracking-tight font-headline text-[#141414]">
                    Welcome back, {{ auth()->user()->name }}
                </h1>
                <p class="text-xs sm:text-sm text-neutral-600 max-w-2xl leading-relaxed">
                    {{ auth()->user()->job_title ?? 'Chief Technology & Systems Officer' }} &bull; Live telemetry across editorial desks, broadcast streams, events, donations, and security.
                </p>
            </div>

            <!-- Quick Action Buttons -->
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button type="button" @click="showBreakingModal = true"
                    class="px-4 py-2.5 bg-[#d9252a] hover:bg-red-700 text-white text-[11px] font-bold uppercase tracking-[0.12em] transition cursor-pointer inline-flex items-center gap-1.5">
                    <span>+ Breaking News Alert</span>
                </button>

                <button type="button" @click="showQuickStoryModal = true"
                    class="px-4 py-2.5 bg-[#141414] hover:bg-[#fa9000] text-white hover:text-[#141414] text-[11px] font-bold uppercase tracking-[0.12em] transition cursor-pointer inline-flex items-center gap-1.5">
                    <span>+ Quick Story Dispatch</span>
                </button>

                <a href="{{ route('admin.categories.index') }}"
                    class="px-3.5 py-2.5 bg-white border border-neutral-300 hover:border-[#141414] text-[#141414] text-[11px] font-bold uppercase tracking-[0.12em] transition inline-flex items-center gap-1.5">
                    <span>Menu &amp; Categories</span>
                    <span class="font-mono text-neutral-500">({{ $menuCategoriesCount }})</span>
                </a>
            </div>
        </div>

        <!-- System Telemetry Ribbon -->
        <div class="mt-5 pt-4 border-t border-neutral-200 grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs text-neutral-600">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 bg-emerald-600 shrink-0"></span>
                <span>System: <strong class="text-[#141414]">Operational</strong></span>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 bg-[#141414] shrink-0"></span>
                <span>Database: <strong class="text-[#141414]">{{ strtoupper($systemInfo['database']) }} Live</strong></span>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 bg-[#fa9000] shrink-0"></span>
                <span>Environment: <strong class="text-[#141414]">{{ ucfirst($systemInfo['environment']) }}</strong></span>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 bg-[#d9252a] shrink-0"></span>
                <span>Live Breaking: <strong class="text-[#141414]">{{ $activeBreakingCount }} Broadcasting</strong></span>
            </div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- 2. EDITORIAL & NEWSROOM KPI CARDS                        -->
    <!-- ======================================================== -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
        <a href="{{ route('admin.articles.index') }}" class="bg-white p-4 border border-neutral-200 border-t-2 border-t-emerald-600 hover:border-[#141414] transition block">
            <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Published Stories</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-black text-[#141414] font-mono">{{ number_format($publishedCount) }}</span>
                @if($todayPublishedCount > 0)
                    <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-1.5 py-0.5">+{{ $todayPublishedCount }} today</span>
                @endif
            </div>
            <span class="text-[11px] text-neutral-500 mt-1 block">Live across {{ $menuCategoriesCount }} active channels</span>
        </a>

        <div class="bg-white p-4 border border-neutral-200 border-t-2 border-t-[#d9252a]">
            <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Total Readership</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-black text-[#d9252a] font-mono">{{ number_format($totalViews) }}</span>
                <span class="text-[10px] uppercase tracking-wider text-neutral-400">views</span>
            </div>
            <span class="text-[11px] text-neutral-500 mt-1 block">{{ number_format($leadStoriesCount) }} featured lead stories</span>
        </div>

        <a href="#review-queue" @click="activeTab = 'review'" class="bg-white p-4 border border-neutral-200 border-t-2 border-t-[#fa9000] hover:border-[#141414] transition block">
            <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Review Queue</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-black text-[#141414] font-mono">{{ number_format($inReviewCount) }}</span>
                @if($inReviewCount > 0)
                    <span class="text-[10px] font-bold text-[#92400e] bg-amber-50 border border-amber-200 px-1.5 py-0.5 uppercase">Pending</span>
                @else
                    <span class="text-[10px] text-neutral-400 uppercase">Clear</span>
                @endif
            </div>
            <span class="text-[11px] text-neutral-500 mt-1 block">Stories awaiting publication</span>
        </a>

        <a href="#review-queue" @click="activeTab = 'drafts'" class="bg-white p-4 border border-neutral-200 border-t-2 border-t-[#141414] hover:border-[#fa9000] transition block">
            <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Drafts Desk</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-black text-[#141414] font-mono">{{ number_format($draftCount) }}</span>
                <span class="text-[10px] text-neutral-400 uppercase">{{ $scheduledCount }} sched.</span>
            </div>
            <span class="text-[11px] text-neutral-500 mt-1 block">Reporters preparing stories</span>
        </a>

        <a href="{{ route('admin.categories.index') }}" class="bg-white p-4 border border-neutral-200 border-t-2 border-t-[#141414] hover:border-[#fa9000] transition block">
            <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Menu Categories</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-black text-[#141414] font-mono">{{ number_format($menuCategoriesCount) }}</span>
                <span class="text-[10px] text-neutral-500 font-mono">/ {{ $totalCategories }} total</span>
            </div>
            <span class="text-[11px] text-neutral-500 mt-1 block">Live on top navigation bar</span>
        </a>

        <a href="{{ route('admin.users.index') }}" class="bg-white p-4 border border-neutral-200 border-t-2 border-t-emerald-600 hover:border-[#141414] transition block">
            <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Newsroom Staff</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-black text-[#141414] font-mono">{{ number_format($totalStaffCount) }}</span>
                <span class="text-[10px] text-emerald-700 font-bold uppercase">Active</span>
            </div>
            <span class="text-[11px] text-neutral-500 mt-1 block">{{ number_format($siteStats['total_users'] ?? $totalStaffCount) }} total user accounts</span>
        </a>
    </div>

    <!-- ======================================================== -->
    <!-- 2B. SITE STATS & OPERATIONS INFO CARDS                   -->
    <!-- ======================================================== -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Donations & Campaigns -->
        <a href="{{ route('admin.donations.index') }}" class="bg-white border border-neutral-200 border-l-4 border-l-emerald-600 p-5 hover:border-[#141414] transition block">
            <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-[0.14em] text-neutral-500">
                <span>Donations &amp; Campaigns</span>
                <span class="text-[#141414]">Open &rarr;</span>
            </div>
            <div class="mt-2 text-xl font-black font-mono text-emerald-700">
                KES {{ number_format($siteStats['donations_raised'] ?? 0, 2) }}
            </div>
            <div class="mt-2 pt-2 border-t border-neutral-200 flex items-center justify-between text-[11px] text-neutral-600">
                <span>{{ number_format($siteStats['donations_count'] ?? 0) }} verified gifts</span>
                <span class="font-semibold text-[#141414]">{{ $siteStats['active_campaigns'] ?? 0 }} active funds</span>
            </div>
        </a>

        <!-- Events & Ticketing -->
        <a href="{{ route('admin.events.index') }}" class="bg-white border border-neutral-200 border-l-4 border-l-[#fa9000] p-5 hover:border-[#141414] transition block">
            <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-[0.14em] text-neutral-500">
                <span>Events &amp; Ticket Sales</span>
                <span class="text-[#141414]">Manage &rarr;</span>
            </div>
            <div class="mt-2 text-xl font-black font-mono text-[#141414]">
                KES {{ number_format($siteStats['tickets_revenue'] ?? 0, 2) }}
            </div>
            <div class="mt-2 pt-2 border-t border-neutral-200 flex items-center justify-between text-[11px] text-neutral-600">
                <span>{{ number_format($siteStats['tickets_sold'] ?? 0) }} tickets sold</span>
                <span class="font-semibold text-[#141414]">{{ $siteStats['events_count'] ?? 0 }} event{{ ($siteStats['events_count'] ?? 0) === 1 ? '' : 's' }}</span>
            </div>
        </a>

        <!-- Live Stream & SOD Studio -->
        <a href="{{ route('admin.streams.index') }}" class="bg-white border border-neutral-200 border-l-4 border-l-[#141414] p-5 hover:border-[#fa9000] transition block">
            <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-[0.14em] text-neutral-500">
                <span>Live Broadcast &amp; SOD</span>
                <span class="text-[#141414]">Studio &rarr;</span>
            </div>
            <div class="mt-2 text-xl font-black font-mono text-[#141414]">
                {{ number_format($siteStats['active_streams'] ?? 0) }} Active Channel{{ ($siteStats['active_streams'] ?? 0) === 1 ? '' : 's' }}
            </div>
            <div class="mt-2 pt-2 border-t border-neutral-200 flex items-center justify-between text-[11px] text-neutral-600">
                <span>{{ $siteStats['sod_streams'] ?? 0 }} SOD &bull; {{ $siteStats['sod_passes_paid'] ?? 0 }} passes</span>
                <span class="font-mono font-semibold text-emerald-700">KES {{ number_format($siteStats['sod_revenue'] ?? 0) }}</span>
            </div>
        </a>

        <!-- WAF Firewall & Security -->
        <a href="{{ route('admin.security.index') }}" class="bg-white border border-neutral-200 border-l-4 border-l-[#d9252a] p-5 hover:border-[#141414] transition block">
            <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-[0.14em] text-neutral-500">
                <span>WAF Firewall &amp; Security</span>
                <span class="text-[#141414]">Inspect &rarr;</span>
            </div>
            <div class="mt-2 text-xl font-black font-mono text-[#d9252a]">
                {{ number_format($siteStats['security_blocked_ips'] ?? 0) }} Blocked IP{{ ($siteStats['security_blocked_ips'] ?? 0) === 1 ? '' : 's' }}
            </div>
            <div class="mt-2 pt-2 border-t border-neutral-200 flex items-center justify-between text-[11px] text-neutral-600">
                <span>{{ number_format($siteStats['security_attacks_24h'] ?? 0) }} threats (24h)</span>
                <span class="font-semibold text-[#141414]">{{ number_format($siteStats['security_hits_stopped'] ?? 0) }} stopped</span>
            </div>
        </a>
    </div>

    @if(auth()->user()->isAdmin())
        <!-- ======================================================== -->
        <!-- 2C. SERVER NODE (/node) IP WHITELIST & ACCESS CONTROL    -->
        <!-- ======================================================== -->
        @include('admin.partials.node-ip-whitelist')
    @endif

    <!-- ======================================================== -->
    <!-- 3. BREAKING NEWS BROADCAST CONTROL DESK                  -->
    <!-- ======================================================== -->
    <div id="breaking-desk" class="bg-white border border-neutral-200 border-t-4 border-t-[#d9252a] overflow-hidden">
        <div class="px-5 py-4 bg-[#f7f7f7] border-b border-neutral-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="px-2 py-0.5 bg-[#d9252a] text-white text-[10px] font-bold uppercase tracking-[0.12em] shrink-0">Ticker</span>
                <div>
                    <h2 class="text-sm font-black uppercase tracking-tight text-[#141414] font-headline">
                        Breaking News Live Broadcast Ticker Controller
                    </h2>
                    <p class="text-[11px] text-neutral-600">Dispatches real-time ticker alerts directly to the public homepage header.</p>
                </div>
            </div>
            <button type="button" @click="showBreakingModal = true"
                class="px-4 py-2 bg-[#d9252a] hover:bg-red-700 text-white text-[11px] font-bold uppercase tracking-[0.12em] transition shrink-0 cursor-pointer">
                + New Breaking Alert
            </button>
        </div>

        <div class="p-4 sm:p-5">
            @if($breakingNewsItems->isEmpty())
                <div class="text-center py-6 text-neutral-500 text-xs">
                    No breaking news alerts currently registered. Click &ldquo;+ New Breaking Alert&rdquo; to dispatch an urgent broadcast.
                </div>
            @else
                <div class="divide-y divide-neutral-200">
                    @foreach($breakingNewsItems as $item)
                        <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-[#f7f7f7]/70 px-2 transition">
                            <div class="flex items-start gap-3 min-w-0">
                                <span class="px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider shrink-0 {{ $item->is_active ? 'bg-red-50 border border-red-200 text-[#d9252a]' : 'bg-neutral-100 border border-neutral-200 text-neutral-600' }}">
                                    {{ $item->is_active ? 'LIVE TICKER' : 'PAUSED' }}
                                </span>
                                <div class="min-w-0">
                                    <h4 class="text-xs sm:text-sm font-bold text-[#141414] leading-snug">
                                        {{ $item->alert_text }}
                                    </h4>
                                    <div class="text-[11px] text-neutral-500 mt-0.5 flex flex-wrap items-center gap-2">
                                        <span>Priority: <strong class="text-[#141414]">{{ $item->priority }}</strong></span>
                                        <span>&bull;</span>
                                        <span>Dispatched: {{ $item->created_at->diffForHumans() }}</span>
                                        @if($item->url)
                                            <span>&bull;</span>
                                            <a href="{{ $item->url }}" target="_blank" class="text-[#92400e] hover:underline truncate max-w-xs">{{ $item->url }}</a>
                                        @elseif($item->article)
                                            <span>&bull;</span>
                                            <a href="{{ route('articles.show', $item->article->slug) }}" target="_blank" class="text-[#92400e] hover:underline truncate">Story: {{ $item->article->title }}</a>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <form method="POST" action="{{ route('admin.breaking-news.toggle', $item->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-2.5 py-1 border text-[11px] font-bold transition cursor-pointer {{ $item->is_active ? 'bg-amber-50 border-amber-200 text-amber-900 hover:bg-amber-100' : 'bg-emerald-50 border-emerald-200 text-emerald-800 hover:bg-emerald-100' }}">
                                        {{ $item->is_active ? 'Pause' : 'Activate' }}
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('admin.breaking-news.destroy', $item->id) }}" onsubmit="return confirm('Remove this breaking news ticker alert?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 border border-neutral-300 bg-white hover:bg-red-50 text-[#d9252a] text-[11px] font-bold transition cursor-pointer">
                                        Remove
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- 4. EDITORIAL WORKFLOW & PUBLISHING STATION               -->
    <!-- ======================================================== -->
    <div id="review-queue" class="bg-white border border-neutral-200 border-t-2 border-t-[#141414] overflow-hidden">
        <!-- Station Header with Multi-Tab Controls -->
        <div class="px-5 py-4 bg-[#f7f7f7] border-b border-neutral-200 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h3 class="text-sm font-black uppercase tracking-tight text-[#141414] font-headline">
                    Editorial Publishing Station &amp; Workflow Queues
                </h3>
                <p class="text-xs text-neutral-600 mt-0.5">Manage articles from raw draft through editorial review and live national broadcast.</p>
            </div>

            <!-- Tabs -->
            <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                <button type="button" @click="activeTab = 'review'" :class="activeTab === 'review' ? 'bg-[#141414] text-white' : 'bg-white border border-neutral-300 text-neutral-700 hover:border-[#141414]'" class="px-3 py-1.5 uppercase tracking-wider transition inline-flex items-center gap-1.5 cursor-pointer">
                    <span>Review Queue</span>
                    <span class="px-1.5 py-0.5 text-[10px] {{ $inReviewCount > 0 ? 'bg-[#d9252a] text-white' : 'bg-neutral-200 text-neutral-700' }}">
                        {{ $inReviewCount }}
                    </span>
                </button>

                <button type="button" @click="activeTab = 'published'" :class="activeTab === 'published' ? 'bg-[#141414] text-white' : 'bg-white border border-neutral-300 text-neutral-700 hover:border-[#141414]'" class="px-3 py-1.5 uppercase tracking-wider transition inline-flex items-center gap-1.5 cursor-pointer">
                    <span>Live Published</span>
                    <span class="px-1.5 py-0.5 text-[10px] bg-emerald-50 text-emerald-800 border border-emerald-200">
                        {{ $publishedCount }}
                    </span>
                </button>

                <button type="button" @click="activeTab = 'drafts'" :class="activeTab === 'drafts' ? 'bg-[#141414] text-white' : 'bg-white border border-neutral-300 text-neutral-700 hover:border-[#141414]'" class="px-3 py-1.5 uppercase tracking-wider transition inline-flex items-center gap-1.5 cursor-pointer">
                    <span>Drafts</span>
                    <span class="px-1.5 py-0.5 text-[10px] bg-neutral-200 text-neutral-700">
                        {{ $draftCount }}
                    </span>
                </button>

                <button type="button" @click="activeTab = 'top'" :class="activeTab === 'top' ? 'bg-[#141414] text-white' : 'bg-white border border-neutral-300 text-neutral-700 hover:border-[#141414]'" class="px-3 py-1.5 uppercase tracking-wider transition inline-flex items-center gap-1.5 cursor-pointer">
                    <span>Top Readership</span>
                </button>
            </div>
        </div>

        <!-- TAB 1: REVIEW QUEUE -->
        <div x-show="activeTab === 'review'" class="divide-y divide-neutral-200">
            @if($reviewQueue->isEmpty())
                <div class="p-8 text-center">
                    <h4 class="text-sm font-bold text-[#141414]">Review Queue is Clear</h4>
                    <p class="text-xs text-neutral-500 mt-1">All submitted articles have been reviewed and published.</p>
                </div>
            @else
                @foreach($reviewQueue as $article)
                    <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-[#f7f7f7]/70 transition">
                        <div class="flex items-start gap-3 min-w-0">
                            <div class="w-16 h-12 bg-neutral-200 overflow-hidden shrink-0">
                                <img src="{{ $article->featured_image }}" alt="" class="w-full h-full object-cover">
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider mb-1">
                                    <span class="text-[#92400e]">{{ $article->category->name ?? 'News' }}</span>
                                    <span class="text-neutral-300">&bull;</span>
                                    <span class="text-amber-800 bg-amber-50 border border-amber-200 px-1.5 py-0.5">Needs Approval</span>
                                </div>
                                <h4 class="text-sm font-bold text-[#141414] truncate">{{ $article->title }}</h4>
                                <p class="text-xs text-neutral-500 line-clamp-1 mt-0.5">{{ $article->summary }}</p>
                                <div class="text-[11px] text-neutral-500 mt-1">
                                    By <strong class="text-[#141414]">{{ $article->author->name ?? 'Staff' }}</strong> &bull; Filed {{ $article->updated_at->diffForHumans() }}
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <form method="POST" action="{{ route('admin.articles.publish', $article) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="px-3.5 py-2 bg-[#141414] hover:bg-[#fa9000] text-white hover:text-[#141414] text-[11px] font-bold uppercase tracking-wider transition cursor-pointer">
                                    Approve &amp; Publish Live
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>

        <!-- TAB 2: LIVE PUBLISHED ARTICLES -->
        <div x-show="activeTab === 'published'" class="divide-y divide-neutral-200">
            @foreach($recentPublished as $article)
                <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-[#f7f7f7]/70 transition">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-16 h-12 bg-neutral-200 overflow-hidden shrink-0">
                            <img src="{{ $article->featured_image }}" alt="" class="w-full h-full object-cover">
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider mb-1">
                                <span class="text-[#92400e]">{{ $article->category->name ?? 'News' }}</span>
                                <span class="text-neutral-300">&bull;</span>
                                <span class="text-emerald-800 bg-emerald-50 border border-emerald-200 px-1.5 py-0.5">Live Broadcast</span>
                                @if($article->is_featured)
                                    <span class="bg-[#d9252a] text-white px-1.5 py-0.5">Featured Lead</span>
                                @endif
                            </div>
                            <h4 class="text-sm font-bold text-[#141414] truncate">
                                <a href="{{ route('articles.show', $article->slug) }}" target="_blank" class="hover:text-[#92400e]">
                                    {{ $article->title }}
                                </a>
                            </h4>
                            <div class="text-[11px] text-neutral-500 mt-1">
                                By <strong class="text-[#141414]">{{ $article->author->name ?? 'Staff' }}</strong> &bull; Published {{ $article->published_at?->diffForHumans() }} &bull; {{ $article->reading_time_minutes }} min read
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-4 shrink-0">
                        <span class="text-xs font-mono font-bold text-[#141414] bg-[#f7f7f7] border border-neutral-200 px-2.5 py-1">
                            {{ number_format($article->view_count) }} views
                        </span>
                        <a href="{{ route('articles.show', $article->slug) }}" target="_blank" class="text-xs text-[#141414] hover:text-[#92400e] font-bold underline decoration-neutral-300">
                            View Story &rarr;
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- TAB 3: DRAFTS -->
        <div x-show="activeTab === 'drafts'" class="divide-y divide-neutral-200">
            @if($recentDrafts->isEmpty())
                <div class="p-8 text-center text-neutral-500 text-xs">
                    No active drafts saved. Click &ldquo;+ Quick Story Dispatch&rdquo; to start drafting a new piece.
                </div>
            @else
                @foreach($recentDrafts as $article)
                    <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-[#f7f7f7]/70 transition">
                        <div class="min-w-0">
                            <span class="text-[10px] font-bold uppercase px-2 py-0.5 bg-[#f7f7f7] border border-neutral-200 text-neutral-700">
                                {{ $article->category->name ?? 'General' }}
                            </span>
                            <h4 class="text-sm font-bold text-[#141414] mt-1">{{ $article->title }}</h4>
                            <p class="text-xs text-neutral-500 mt-0.5 line-clamp-1">{{ $article->summary }}</p>
                            <span class="text-[11px] text-neutral-500 mt-1 block">Author: {{ $article->author->name ?? 'Staff' }} &bull; Last updated {{ $article->updated_at->diffForHumans() }}</span>
                        </div>
                        <form method="POST" action="{{ route('admin.articles.publish', $article) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="px-3.5 py-1.5 bg-[#141414] hover:bg-[#fa9000] text-white hover:text-[#141414] text-xs font-bold uppercase tracking-wider transition cursor-pointer">
                                Publish Direct
                            </button>
                        </form>
                    </div>
                @endforeach
            @endif
        </div>

        <!-- TAB 4: TOP READERSHIP -->
        <div x-show="activeTab === 'top'" class="divide-y divide-neutral-200">
            @foreach($topArticles as $index => $article)
                <div class="p-4 sm:p-5 flex items-center justify-between hover:bg-[#f7f7f7]/70 transition">
                    <div class="flex items-center gap-4 min-w-0">
                        <span class="text-2xl font-black text-neutral-300 font-headline w-8 shrink-0">
                            {{ sprintf('%02d', $index + 1) }}
                        </span>
                        <div class="min-w-0">
                            <span class="text-[10px] font-bold uppercase text-[#92400e] block">
                                {{ $article->category->name ?? 'News' }}
                            </span>
                            <h4 class="text-sm font-bold text-[#141414] truncate">
                                <a href="{{ route('articles.show', $article->slug) }}" target="_blank" class="hover:text-[#92400e]">
                                    {{ $article->title }}
                                </a>
                            </h4>
                            <span class="text-[11px] text-neutral-500">By {{ $article->author->name ?? 'Editorial Desk' }} &bull; {{ $article->published_at?->toFormattedDateString() }}</span>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="text-sm font-mono font-black text-[#d9252a] block">
                            {{ number_format($article->view_count) }}
                        </span>
                        <span class="text-[10px] text-neutral-500">verified views</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- 5. CHANNEL / CATEGORY PERFORMANCE TELEMETRY MATRIX       -->
    <!-- ======================================================== -->
    <div id="channel-matrix" class="bg-white border border-neutral-200 border-t-2 border-t-[#fa9000] overflow-hidden">
        <div class="px-5 py-4 bg-[#f7f7f7] border-b border-neutral-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-black uppercase tracking-tight text-[#141414] font-headline">
                    Broadcast Channel &amp; News Category Coverage
                </h3>
                <p class="text-xs text-neutral-600 mt-0.5">Distribution of news stories, pageview telemetry, and public navigation menu status.</p>
            </div>
            <a href="{{ route('admin.categories.index') }}" class="px-3.5 py-2 bg-[#141414] hover:bg-[#fa9000] text-white hover:text-[#141414] text-[11px] font-bold uppercase tracking-[0.12em] transition shrink-0">
                Configure Menu Ordering &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-[#141414]">
                <thead class="bg-white text-[10px] uppercase font-bold tracking-[0.12em] text-neutral-500 border-b border-neutral-200">
                    <tr>
                        <th class="py-3 px-4">Channel Name</th>
                        <th class="py-3 px-4">Slug / Route</th>
                        <th class="py-3 px-4 text-center">Story Volume</th>
                        <th class="py-3 px-4 text-center">Total Readership</th>
                        <th class="py-3 px-4 text-center">Public Nav Bar</th>
                        <th class="py-3 px-4 text-right">Channel Link</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    @foreach($categories as $cat)
                        <tr class="hover:bg-[#f7f7f7]/70 transition">
                            <td class="py-3 px-4 font-bold text-[#141414] flex items-center gap-2">
                                <span class="w-2 h-2 {{ $cat->is_active ? 'bg-emerald-600' : 'bg-neutral-300' }}"></span>
                                <span>{{ $cat->name }}</span>
                            </td>
                            <td class="py-3 px-4 text-neutral-500 font-mono text-[11px]">
                                /category/{{ $cat->slug }}
                            </td>
                            <td class="py-3 px-4 text-center font-mono font-bold text-[#141414]">
                                {{ $cat->articles_count }}
                            </td>
                            <td class="py-3 px-4 text-center font-mono font-bold text-[#d9252a]">
                                {{ number_format((int) $cat->articles_sum_view_count) }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($cat->show_in_menu)
                                    <span class="bg-[#f7f7f7] text-[#141414] border border-neutral-300 text-[10px] font-bold px-2 py-0.5">
                                        Top Menu (Order: {{ $cat->display_order }})
                                    </span>
                                @else
                                    <span class="text-neutral-400 text-[10px]">Archived Only</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right">
                                <a href="{{ route('categories.show', $cat->slug) }}" target="_blank" class="text-[#141414] hover:text-[#92400e] font-bold underline decoration-neutral-300">
                                    View Live Wire &rarr;
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- 6. LOWER DUAL-COLUMN: STAFF DIRECTORY & COMMERCIAL OPS   -->
    <!-- ======================================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- Left 7 Cols: Newsroom Staff & Roles -->
        <div class="lg:col-span-7 bg-white border border-neutral-200 border-t-2 border-t-[#141414] overflow-hidden">
            <div class="px-5 py-4 bg-[#f7f7f7] border-b border-neutral-200 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-black uppercase tracking-tight text-[#141414] font-headline">
                        Newsroom Staff &amp; Editorial Bureau
                    </h3>
                    <p class="text-xs text-neutral-600 mt-0.5">{{ $totalStaffCount }} active journalists &amp; editors registered.</p>
                </div>
                <a href="{{ route('admin.users.index') }}" class="text-[11px] font-bold uppercase tracking-wider text-[#141414] hover:text-[#92400e]">
                    Manage Staff &rarr;
                </a>
            </div>

            <div class="divide-y divide-neutral-200">
                @foreach($staffUsers as $staff)
                    <div class="p-4 flex items-center justify-between hover:bg-[#f7f7f7]/70 transition">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 bg-[#141414] text-white font-bold flex items-center justify-center shrink-0 uppercase text-xs">
                                {{ substr($staff->name, 0, 2) }}
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-xs font-bold text-[#141414] truncate">{{ $staff->name }}</h4>
                                <span class="text-[11px] text-neutral-500 block truncate">{{ $staff->job_title ?? 'Staff Journalist' }}</span>
                                <span class="text-[10px] text-neutral-500 font-mono">{{ $staff->email }}</span>
                            </div>
                        </div>

                        <div class="text-right shrink-0 flex flex-wrap justify-end gap-1">
                            @foreach($staff->roles as $role)
                                <span class="text-[9px] font-bold uppercase tracking-wider px-2 py-0.5 border {{ $role->slug === 'super-admin' ? 'bg-red-50 border-red-200 text-[#d9252a]' : 'bg-[#f7f7f7] border-neutral-300 text-[#141414]' }}">
                                    {{ $role->name }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Right 5 Cols: Monetization, Audience & System Platform -->
        <div class="lg:col-span-5 space-y-6">

            <!-- Commercial Operations Card -->
            <div class="bg-white border border-neutral-200 border-t-2 border-t-[#fa9000] p-5">
                <div class="flex items-center justify-between pb-3 border-b border-neutral-200">
                    <h3 class="text-xs font-black uppercase tracking-[0.12em] text-[#141414] font-headline">
                        Monetization &amp; Audience Desks
                    </h3>
                    <a href="{{ route('admin.settings.index', ['tab' => 'monetization']) }}" class="text-[10px] font-bold uppercase tracking-wider text-[#92400e] hover:underline">
                        AdSense &amp; Ads &rarr;
                    </a>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-3 text-xs">
                    <div class="bg-[#f7f7f7] p-3 border border-neutral-200">
                        <span class="text-[10px] text-neutral-500 uppercase font-bold tracking-wider block">Active Ad Banners</span>
                        <span class="text-xl font-black text-[#141414] font-mono mt-1 block">{{ $totalAdsCount }} Slots</span>
                    </div>

                    <div class="bg-[#f7f7f7] p-3 border border-neutral-200">
                        <span class="text-[10px] text-neutral-500 uppercase font-bold tracking-wider block">Newsletter Subscribers</span>
                        <span class="text-xl font-black text-[#141414] font-mono mt-1 block">{{ number_format($subscribersCount) }}</span>
                    </div>

                    <div class="bg-[#f7f7f7] p-3 border border-neutral-200">
                        <span class="text-[10px] text-neutral-500 uppercase font-bold tracking-wider block">Total Comments</span>
                        <span class="text-xl font-black text-[#141414] font-mono mt-1 block">{{ number_format($totalCommentsCount) }}</span>
                    </div>

                    <div class="bg-[#f7f7f7] p-3 border border-neutral-200">
                        <span class="text-[10px] text-neutral-500 uppercase font-bold tracking-wider block">Pending Moderation</span>
                        <span class="text-xl font-black text-amber-700 font-mono mt-1 block">{{ number_format($commentsPendingCount) }}</span>
                    </div>
                </div>
            </div>

            <!-- Platform Architecture & Server Telemetry -->
            <div class="bg-white border border-neutral-200 border-t-2 border-t-[#141414] p-5">
                <div class="flex items-center justify-between pb-3 border-b border-neutral-200">
                    <h3 class="text-xs font-black uppercase tracking-[0.12em] text-[#141414] font-headline">
                        Platform Infrastructure
                    </h3>
                    <span class="text-[10px] font-mono text-neutral-500">v{{ $systemInfo['laravel_version'] }}</span>
                </div>

                <dl class="mt-3 divide-y divide-neutral-200 text-xs">
                    <div class="py-2 flex items-center justify-between">
                        <dt class="text-neutral-500">Framework</dt>
                        <dd class="font-bold text-[#141414]">Laravel {{ $systemInfo['laravel_version'] }}</dd>
                    </div>
                    <div class="py-2 flex items-center justify-between">
                        <dt class="text-neutral-500">PHP Runtime</dt>
                        <dd class="font-mono text-[#141414]">{{ $systemInfo['php_version'] }}</dd>
                    </div>
                    <div class="py-2 flex items-center justify-between">
                        <dt class="text-neutral-500">Database Engine</dt>
                        <dd class="font-bold text-[#141414]">{{ strtoupper($systemInfo['database']) }}</dd>
                    </div>
                    <div class="py-2 flex items-center justify-between">
                        <dt class="text-neutral-500">Newsroom Timezone</dt>
                        <dd class="text-[#141414]">{{ $systemInfo['timezone'] }}</dd>
                    </div>
                </dl>
            </div>

        </div>
    </div>

    <!-- ======================================================== -->
    <!-- MODAL 1: FAST BREAKING NEWS ALERT DISPATCH               -->
    <!-- ======================================================== -->
    <div x-show="showBreakingModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-black/60 flex items-center justify-center p-4" x-transition>
        <div class="bg-white max-w-lg w-full border border-neutral-200 border-t-4 border-t-[#d9252a] overflow-hidden" @click.away="showBreakingModal = false">
            <div class="px-5 py-4 bg-[#f7f7f7] border-b border-neutral-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 bg-[#d9252a] text-white text-[10px] font-bold uppercase tracking-wider">Live</span>
                    <h3 class="text-sm font-black uppercase tracking-tight text-[#141414] font-headline">
                        Dispatch Breaking News Alert
                    </h3>
                </div>
                <button type="button" @click="showBreakingModal = false" class="text-neutral-500 hover:text-[#141414] text-xl font-bold cursor-pointer">&times;</button>
            </div>

            <form method="POST" action="{{ route('admin.breaking-news.store') }}" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-[0.12em] text-neutral-600 mb-1.5">
                        Alert Ticker Headline <span class="text-[#d9252a]">*</span>
                    </label>
                    <input type="text" name="alert_text" required placeholder="e.g. NATIONAL ASSEMBLY APPROVES CRUCIAL DEVOLUTION REVENUE ALLOCATION"
                        class="w-full text-xs p-2.5 bg-[#f7f7f7] border border-neutral-300 focus:bg-white focus:border-[#141414] focus:outline-none font-headline font-bold text-[#141414]">
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-[0.12em] text-neutral-600 mb-1.5">
                        Target Story URL (Optional)
                    </label>
                    <input type="url" name="url" placeholder="http://127.0.0.1:8001/articles/your-slug"
                        class="w-full text-xs p-2.5 bg-[#f7f7f7] border border-neutral-300 focus:bg-white focus:border-[#141414] focus:outline-none text-[#141414]">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-[0.12em] text-neutral-600 mb-1.5">
                            Urgency Priority (1 - 10)
                        </label>
                        <input type="number" name="priority" value="8" min="1" max="10"
                            class="w-full text-xs p-2.5 bg-[#f7f7f7] border border-neutral-300 focus:bg-white focus:border-[#141414] focus:outline-none text-[#141414]">
                    </div>

                    <div class="flex items-center pt-6">
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" checked class="border-neutral-300 text-[#d9252a] focus:ring-0">
                            <span class="ml-2 text-xs font-bold text-[#141414]">Activate Immediately</span>
                        </label>
                    </div>
                </div>

                <div class="pt-4 border-t border-neutral-200 flex items-center justify-end gap-2">
                    <button type="button" @click="showBreakingModal = false" class="px-4 py-2 border border-neutral-300 text-xs font-bold uppercase text-neutral-700 hover:border-[#141414] cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 bg-[#d9252a] hover:bg-red-700 text-white text-xs font-bold uppercase tracking-wider transition cursor-pointer">
                        Broadcast Live Alert
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- MODAL 2: QUICK EDITORIAL STORY DISPATCH                  -->
    <!-- ======================================================== -->
    <div x-show="showQuickStoryModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-black/60 flex items-center justify-center p-4" x-transition>
        <div class="bg-white max-w-xl w-full border border-neutral-200 border-t-4 border-t-[#fa9000] overflow-hidden" @click.away="showQuickStoryModal = false">
            <div class="px-5 py-4 bg-[#f7f7f7] border-b border-neutral-200 flex items-center justify-between">
                <h3 class="text-sm font-black uppercase tracking-tight text-[#141414] font-headline">
                    Quick Story Dispatch
                </h3>
                <button type="button" @click="showQuickStoryModal = false" class="text-neutral-500 hover:text-[#141414] text-xl font-bold cursor-pointer">&times;</button>
            </div>

            <form method="POST" action="{{ route('admin.articles.quick-create') }}" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-[0.12em] text-neutral-600 mb-1.5">
                        Article Headline <span class="text-[#d9252a]">*</span>
                    </label>
                    <input type="text" name="title" required placeholder="Enter compelling editorial headline..."
                        class="w-full text-xs p-2.5 bg-[#f7f7f7] border border-neutral-300 focus:bg-white focus:border-[#141414] focus:outline-none font-headline font-bold text-[#141414]">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-[0.12em] text-neutral-600 mb-1.5">
                            Category Desk <span class="text-[#d9252a]">*</span>
                        </label>
                        <select name="category_id" required class="w-full text-xs p-2.5 bg-[#f7f7f7] border border-neutral-300 focus:bg-white focus:border-[#141414] focus:outline-none text-[#141414]">
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-[0.12em] text-neutral-600 mb-1.5">
                            Publishing Status <span class="text-[#d9252a]">*</span>
                        </label>
                        <select name="status" required class="w-full text-xs p-2.5 bg-[#f7f7f7] border border-neutral-300 focus:bg-white focus:border-[#141414] focus:outline-none text-[#141414]">
                            <option value="published">Publish Immediately (Live)</option>
                            <option value="in_review">Submit for Review</option>
                            <option value="draft">Save as Working Draft</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-[0.12em] text-neutral-600 mb-1.5">
                        Lead Summary &amp; Teaser <span class="text-[#d9252a]">*</span>
                    </label>
                    <textarea name="summary" rows="3" required placeholder="Summarize the core reporting and key facts for readers..."
                        class="w-full text-xs p-2.5 bg-[#f7f7f7] border border-neutral-300 focus:bg-white focus:border-[#141414] focus:outline-none text-[#141414]"></textarea>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-[0.12em] text-neutral-600 mb-1.5">
                        Featured Image URL (Optional)
                    </label>
                    <input type="url" name="featured_image" placeholder="https://images.unsplash.com/photo-..."
                        class="w-full text-xs p-2.5 bg-[#f7f7f7] border border-neutral-300 focus:bg-white focus:border-[#141414] focus:outline-none text-[#141414]">
                </div>

                <div class="flex items-center">
                    <label class="inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="is_featured" value="1" class="border-neutral-300 text-[#141414] focus:ring-0">
                        <span class="ml-2 text-xs font-bold text-[#141414]">Pin as Featured Story</span>
                    </label>
                </div>

                <div class="pt-4 border-t border-neutral-200 flex items-center justify-end gap-2">
                    <button type="button" @click="showQuickStoryModal = false" class="px-4 py-2 border border-neutral-300 text-xs font-bold uppercase text-neutral-700 hover:border-[#141414] cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 bg-[#141414] hover:bg-[#fa9000] text-white hover:text-[#141414] text-xs font-bold uppercase tracking-wider transition cursor-pointer">
                        Dispatch Article
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
