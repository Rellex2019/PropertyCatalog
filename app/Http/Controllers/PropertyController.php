<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Support\CatalogCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class PropertyController extends Controller
{
    public function sitemap(): \Illuminate\Http\Response
    {
        $xml = Cache::remember(CatalogCache::SITEMAP_KEY, CatalogCache::SITEMAP_TTL, function () {
            $urls = [
                ['loc' => route('home'), 'lastmod' => now()->toAtomString(), 'priority' => '1.0'],
                ['loc' => route('catalog.index'), 'lastmod' => now()->toAtomString(), 'priority' => '0.9'],
            ];

            Property::published()->latest('updated_at')->get()->each(function (Property $property) use (&$urls) {
                $urls[] = [
                    'loc' => route('catalog.show', $property->slug),
                    'lastmod' => $property->updated_at?->toAtomString() ?? now()->toAtomString(),
                    'priority' => '0.7',
                ];
            });

            $escape = fn ($value) => htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xml = '<?xml version="1.0" encoding="UTF-8"?>';
            $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

            foreach ($urls as $item) {
                $xml .= '<url>';
                $xml .= '<loc>'.$escape($item['loc']).'</loc>';
                $xml .= '<lastmod>'.$escape($item['lastmod']).'</lastmod>';
                $xml .= '<priority>'.$escape($item['priority']).'</priority>';
                $xml .= '</url>';
            }

            $xml .= '</urlset>';

            return $xml;
        });

        return response($xml, 200)
            ->header('Content-Type', 'application/xml')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    public function home(): Response
    {
        $payload = Cache::remember(CatalogCache::HOME_KEY, CatalogCache::HOME_TTL, function () {
            $featured = Property::published()
                ->with('images')
                ->featured()
                ->latest('published_at')
                ->take(3)
                ->get();

            if ($featured->count() < 3) {
                $featured = $featured
                    ->merge(
                        Property::published()
                            ->with('images')
                            ->whereNotIn('id', $featured->pluck('id'))
                            ->latest('published_at')
                            ->take(3 - $featured->count())
                            ->get(),
                    )
                    ->values();
            }

            $popularCities = Property::published()
                ->whereNotNull('city')
                ->selectRaw('city, COUNT(*) as count')
                ->groupBy('city')
                ->orderByDesc('count')
                ->limit(6)
                ->get()
                ->map(fn ($item) => [
                    'name' => $item->city,
                    'count' => (int) $item->count,
                ]);

            return [
                'featuredProperties' => $featured->toArray(),
                'popularCities' => $popularCities->toArray(),
                'statistics' => [
                    'total' => Property::published()->count(),
                    'for_sale' => Property::published()->count(),
                    'featured' => Property::published()->featured()->count(),
                    'cities' => Property::published()->whereNotNull('city')->distinct()->count('city'),
                ],
            ];
        });

        return Inertia::render('Home', $payload);
    }

    public function index(): Response
    {
        $payload = Cache::remember(CatalogCache::CATALOG_INDEX_KEY, CatalogCache::CATALOG_INDEX_TTL, function () {
            $properties = Property::published()
                ->with('images')
                ->latest('published_at')
                ->take(50)
                ->get();

            return [
                'properties' => $properties->toArray(),
                'total' => Property::published()->count(),
            ];
        });

        return Inertia::render('Catalog/Index', $payload);
    }

    public function search(Request $request): JsonResponse
    {
        $params = [
            'search' => $request->input('search'),
            'type' => $request->input('type'),
            'status' => $request->input('status'),
            'priceMin' => $request->input('priceMin'),
            'priceMax' => $request->input('priceMax'),
            'rooms' => $request->input('rooms'),
        ];

        $key = CatalogCache::searchKey($params);

        $payload = Cache::remember($key, CatalogCache::SEARCH_TTL, function () use ($request) {
            $query = Property::published()->with('images');

            if ($request->filled('search')) {
                $search = $request->string('search')->toString();
                $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%");
                });
            }

            if ($request->input('type') && $request->input('type') !== 'all') {
                $query->where('type', $request->input('type'));
            }

            if ($request->input('status') && $request->input('status') !== 'all') {
                $query->where('status', $request->input('status'));
            }

            if ($request->filled('priceMin') && is_numeric($request->input('priceMin'))) {
                $query->where('price', '>=', $request->input('priceMin'));
            }

            if ($request->filled('priceMax') && is_numeric($request->input('priceMax'))) {
                $query->where('price', '<=', $request->input('priceMax'));
            }

            if ($request->input('rooms') && $request->input('rooms') !== 'all') {
                $roomsRaw = $request->input('rooms');
                if ((string) $roomsRaw === 'studio' || (string) $roomsRaw === '0') {
                    $query->where('rooms', 0);
                } else {
                    $rooms = (int) $roomsRaw;
                    if ($rooms >= 4) {
                        $query->where('rooms', '>=', 4);
                    } else {
                        $query->where('rooms', $rooms);
                    }
                }
            }

            $query->latest('published_at');

            $total = (clone $query)->count();
            $properties = $query->take(50)->get();

            return [
                'properties' => $properties->toArray(),
                'total' => $total,
            ];
        });

        return response()->json($payload);
    }

    public function show(Property $property): Response
    {
        $key = CatalogCache::propertyShowKey($property->slug ?? (string) $property->id);

        $payload = Cache::remember($key, CatalogCache::SHOW_TTL, function () use ($property) {
            $similarProperties = Property::published()
                ->with('images')
                ->where('type', $property->type)
                ->where('id', '!=', $property->id)
                ->limit(3)
                ->get();

            $fresh = $property->load('images');

            return [
                'property' => $fresh->toArray(),
                'similarProperties' => $similarProperties->toArray(),
                'propertyUrl' => route('catalog.show', $property->slug),
                'seoTitle' => $fresh->seo_title,
            ];
        });

        return Inertia::render('Catalog/Show', $payload);
    }
}
