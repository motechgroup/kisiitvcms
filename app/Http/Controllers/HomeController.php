<?php

namespace App\Http\Controllers;

use App\Models\AdPlacement;
use App\Models\Article;
use App\Models\BreakingNews;
use App\Models\Category;
use App\Models\Event;
use App\Models\HomepageSection;
use App\Models\LiveBlog;
use App\Models\LiveStream;
use App\Models\SiteSetting;
use App\Models\Tag;
use App\Services\GeoLocationService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Listing columns needed on homepage cards (omits large HTML content bodies).
     *
     * @var array<int, string>
     */
    private const LISTING_COLUMNS = [
        'id',
        'title',
        'slug',
        'summary',
        'featured_image',
        'category_id',
        'subcategory_id',
        'user_id',
        'published_at',
        'view_count',
        'is_featured',
        'is_breaking',
        'article_type',
        'reading_time_minutes',
        'video_url',
        'status',
    ];

    /**
     * Display the newsroom public homepage.
     */
    public function index(Request $request): View|Response
    {
        $navCategories = Category::cachedNavCategories();

        // 1. Breaking News ticker items
        $breakingNews = BreakingNews::active()->get();

        // 2. Lead Story
        $leadSection = HomepageSection::where('slug', 'lead-story')->active()->first();
        $leadStory = $leadSection?->articles()
            ->select(array_map(fn (string $col) => "articles.{$col}", self::LISTING_COLUMNS))
            ->published()
            ->with(['category:id,name,slug', 'author:id,name,username,avatar_path'])
            ->first();

        if (! $leadStory) {
            $leadStory = Article::select(self::LISTING_COLUMNS)
                ->published()
                ->where('is_featured', true)
                ->with(['category:id,name,slug', 'author:id,name,username,avatar_path'])
                ->latest('published_at')
                ->first();
        }

        $excludeIds = $leadStory ? [$leadStory->id] : [];

        // 3. Secondary Featured Stories (Top 3)
        $secondaryFeatured = Article::select(self::LISTING_COLUMNS)
            ->published()
            ->whereNotIn('id', $excludeIds)
            ->where('is_featured', true)
            ->with(['category:id,name,slug', 'author:id,name,username,avatar_path'])
            ->latest('published_at')
            ->take(3)
            ->get();

        $excludeIds = array_merge($excludeIds, $secondaryFeatured->pluck('id')->all());

        // 4. Latest News Wire
        $latestNews = Article::select(self::LISTING_COLUMNS)
            ->published()
            ->whereNotIn('id', $excludeIds)
            ->with(['category:id,name,slug', 'author:id,name,username,avatar_path'])
            ->latest('published_at')
            ->take(8)
            ->get();

        // 5. Most Read Stories (Trending / Top Views)
        $mostRead = Article::select(self::LISTING_COLUMNS)
            ->published()
            ->with(['category:id,name,slug', 'author:id,name,username,avatar_path'])
            ->orderByDesc('view_count')
            ->take(6)
            ->get();

        // 6. Category-specific sections (batch category lookup in 1 query)
        $keyCategories = [
            'kenya', 'politics', 'counties', 'business', 'world',
            'crime', 'education', 'technology', 'sports', 'entertainment',
            'lifestyle', 'opinion', 'video',
        ];

        $categoriesBySlug = Category::whereIn('slug', $keyCategories)->get()->keyBy('slug');
        $categoryArticles = [];

        foreach ($keyCategories as $slug) {
            $cat = $categoriesBySlug->get($slug);
            if ($cat) {
                $categoryArticles[$slug] = [
                    'category' => $cat,
                    'articles' => Article::select(self::LISTING_COLUMNS)
                        ->published()
                        ->forCategory($cat->id)
                        ->with(['category:id,name,slug', 'author:id,name,username,avatar_path'])
                        ->latest('published_at')
                        ->take(4)
                        ->get(),
                ];
            }
        }

        // 7. Active Live Blog
        $liveBlog = LiveBlog::active()
            ->with(['updates' => fn ($q) => $q->with('author:id,name,username,avatar_path')->take(5)])
            ->latest('started_at')
            ->first();

        // 8. Trending Tags
        $trendingTags = Tag::withCount('articles')
            ->orderByDesc('articles_count')
            ->take(8)
            ->get();

        // 9. Advertisements (single batched placement lookup)
        $adPlacements = AdPlacement::whereIn('slug', [
            'header-leaderboard',
            'sidebar-mrec',
            'content-billboard',
        ])->get()->keyBy('slug');

        $headerAd = $adPlacements->get('header-leaderboard')?->activeAdvertisement();
        $sidebarAd = $adPlacements->get('sidebar-mrec')?->activeAdvertisement();
        $contentAd = $adPlacements->get('content-billboard')?->activeAdvertisement();

        $heroSpotlight = $this->resolveHeroSpotlight($request);

        return response()
            ->view('home', compact(
                'breakingNews',
                'navCategories',
                'heroSpotlight',
                'leadStory',
                'secondaryFeatured',
                'latestNews',
                'mostRead',
                'categoryArticles',
                'liveBlog',
                'trendingTags',
                'headerAd',
                'sidebarAd',
                'contentAd'
            ))
            ->header('Cache-Control', 'no-cache, private')
            ->header('Vary', 'CF-IPCountry, CloudFront-Viewer-Country, X-Country-Code');
    }

    /**
     * Resolve optional admin-toggled Event or Live/SOD Stream spotlight for the homepage hero section.
     *
     * @return array<string, mixed>|null
     */
    protected function resolveHeroSpotlight(?Request $request = null): ?array
    {
        $type = (string) SiteSetting::get('hero_spotlight_type', '');
        $id = (int) SiteSetting::get('hero_spotlight_id', 0);

        if ($type === '' || $id <= 0) {
            return null;
        }

        if ($type === 'event') {
            $event = Event::with('ticketTypes')->where('is_published', true)->find($id);
            if (! $event) {
                return null;
            }

            return [
                'type' => 'event',
                'title' => $event->title,
                'summary' => $event->summary ?: $event->description,
                'venue' => $event->venue,
                'city' => $event->city,
                'date_label' => $event->starts_at?->timezone('Africa/Nairobi')->format('D, M j, Y · g:i A').' EAT',
                'image_url' => $event->flyerImageUrl() ?: $event->coverImageUrl(),
                'starting_price' => $event->startingPrice(),
                'currency' => $event->currency ?: 'KES',
                'url' => route('events.show', $event->slug),
            ];
        }

        if ($type === 'stream') {
            $stream = LiveStream::where('is_active', true)->find($id);
            if (! $stream) {
                return null;
            }

            $countryCode = $request
                ? app(GeoLocationService::class)->resolveCountryCode($request)
                : 'KE';
            $pricing = $stream->resolveSodPricing($countryCode);

            return [
                'type' => 'stream',
                'is_sod' => (bool) $stream->is_sod,
                'title' => $stream->title,
                'description' => $stream->description,
                'status' => $stream->status,
                'has_countdown' => $stream->hasUpcomingCountdown(),
                'scheduled_iso' => $stream->scheduled_at?->toIso8601String(),
                'scheduled_label' => $stream->scheduled_at
                    ? $stream->scheduled_at->timezone('Africa/Nairobi')->format('D, M j, Y · g:i A').' EAT'
                    : null,
                'price' => (float) $pricing['price'],
                'currency' => $pricing['currency'],
                'poster_url' => $stream->posterUrl(),
                'url' => $stream->is_sod ? $stream->sodUrl() : route('live.index'),
            ];
        }

        return null;
    }
}
