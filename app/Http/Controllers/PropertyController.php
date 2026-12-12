<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\PropertyGroup;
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
                ->with(['images', 'groups'])
                ->latest('published_at')
                ->take(50)
                ->get();

            return [
                'properties' => $properties->toArray(),
                'total' => Property::published()->count(),
                'groups' => PropertyGroup::orderBy('name')->get(['id', 'name'])->values()->all(),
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
                $search = trim($request->string('search')->toString());
                $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%");

                    $numCandidate = preg_replace('/^[^0-9]+|[^0-9]+$/u', '', $search);
                    if ($numCandidate !== '' && preg_match('/^\d+$/', $numCandidate)) {
                        $number = (int) $numCandidate;
                        if ($number > 0 && $number % 11 === 0) {
                            $query->orWhere('id', intdiv($number, 11));
                        }
                        if ($number > 0) {
                            $query->orWhere('id', $number);
                        }
                    }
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
            $fresh = $property->load([
                'images',
                'groups.properties' => function ($q) use ($property) {
                    $q->published()
                        ->with('images')
                        ->where('properties.id', '!=', $property->id)
                        ->latest('published_at')
                        ->limit(12);
                },
            ]);
            $similarProperties = $this->findSimilarProperties($fresh);

            $propertyGroups = $fresh->groups->map(function ($group) {
                return [
                    'id' => $group->id,
                    'name' => $group->name,
                    'properties' => $group->properties->map(fn ($p) => $p->toArray())->values()->all(),
                ];
            })->filter(fn ($g) => count($g['properties']) > 0)->values()->all();

            return [
                'property' => $fresh->toArray(),
                'similarProperties' => $similarProperties->toArray(),
                'propertyGroups' => $propertyGroups,
                'propertyUrl' => route('catalog.show', $property->slug),
                'seoTitle' => $fresh->seo_title,
            ];
        });

        return Inertia::render('Catalog/Show', $payload);
    }


    /**
     * @return IlluminateSupportCollection<int, Property>
     */
    private function findSimilarProperties(Property $property)
    {
        $base = Property::published()
            ->with('images')
            ->where('id', '!=', $property->id);

        $query = clone $base;
        $strictLocation = false;

        if (!empty($property->city)) {
            $query->where('city', $property->city);
            $strictLocation = true;
        } elseif (!empty($property->region)) {
            $query->where('region', $property->region);
            $strictLocation = true;
        }

        $candidates = (clone $query)
            ->latest('published_at')
            ->limit(60)
            ->get();

        if ($candidates->count() < 3 && $strictLocation) {
            $fallback = clone $base;
            if (!empty($property->city) && !empty($property->region)) {
                $fallback->where(function ($q) use ($property) {
                    $q->where('city', $property->city)->orWhere('region', $property->region);
                });
            } elseif (!empty($property->region)) {
                $fallback->where('region', $property->region);
            }
            // if only city was set and gave <3, broaden to all published
            $more = (!empty($property->city) && empty($property->region))
                ? (clone $base)->latest('published_at')->limit(60)->get()
                : $fallback->latest('published_at')->limit(60)->get();
            $candidates = $candidates->merge($more)->unique('id')->values();
        }

        if ($candidates->isEmpty()) {
            $candidates = (clone $base)->latest('published_at')->limit(60)->get();
        }

        $targetPrice = $this->effectivePrice($property);
        $targetArea = is_numeric($property->area) ? (float) $property->area : null;
        $targetLand = is_numeric($property->land_area) ? (float) $property->land_area : null;
        $targetRooms = is_numeric($property->rooms) ? (int) $property->rooms : null;

        $targetAmenities = collect(is_array($property->amenities) ? $property->amenities : [])
            ->map(fn ($v) => mb_strtolower(trim((string) $v)))
            ->filter()
            ->unique()
            ->values();

        return $candidates
            ->map(function (Property $candidate) use ($property, $targetPrice, $targetArea, $targetLand, $targetRooms, $targetAmenities) {
                $score = 0.0;

                if (!empty($property->city) && $candidate->city === $property->city) {
                    $score += 200;
                } elseif (!empty($property->region) && $candidate->region === $property->region) {
                    $score += 120;
                }

                $candidatePrice = $this->effectivePrice($candidate);
                if ($targetPrice !== null && $candidatePrice !== null && $targetPrice > 0) {
                    $priceDiffRatio = abs($targetPrice - $candidatePrice) / $targetPrice;
                    $score += max(0, 90 * (1 - min($priceDiffRatio, 1)));
                }

                if ($candidate->type === $property->type) {
                    $score += 60;
                }

                $candidateAmenities = collect(is_array($candidate->amenities) ? $candidate->amenities : [])
                    ->map(fn ($v) => mb_strtolower(trim((string) $v)))
                    ->filter()
                    ->unique()
                    ->values();
                if ($targetAmenities->isNotEmpty() && $candidateAmenities->isNotEmpty()) {
                    $common = $targetAmenities->intersect($candidateAmenities)->count();
                    $ratio = $common / max($targetAmenities->count(), 1);
                    $score += min(35, $ratio * 35);
                }

                if ($targetRooms !== null && is_numeric($candidate->rooms)) {
                    $roomsDiff = abs($targetRooms - (int) $candidate->rooms);
                    if ($roomsDiff === 0) {
                        $score += 20;
                    } elseif ($roomsDiff === 1) {
                        $score += 8;
                    }
                }

                if ($targetArea !== null && is_numeric($candidate->area) && $targetArea > 0) {
                    $areaDiffRatio = abs($targetArea - (float) $candidate->area) / $targetArea;
                    $score += max(0, 10 * (1 - min($areaDiffRatio, 1)));
                }

                if ($targetLand !== null && is_numeric($candidate->land_area) && $targetLand > 0) {
                    $landDiffRatio = abs($targetLand - (float) $candidate->land_area) / $targetLand;
                    $score += max(0, 10 * (1 - min($landDiffRatio, 1)));
                }

                $candidate->similarity_score = $score;
                return $candidate;
            })
            ->sort(function (Property $a, Property $b) {
                $scoreCmp = ($b->similarity_score <=> $a->similarity_score);
                if ($scoreCmp !== 0) {
                    return $scoreCmp;
                }

                return ($b->published_at?->getTimestamp() ?? 0) <=> ($a->published_at?->getTimestamp() ?? 0);
            })
            ->take(3)
            ->values();
    }

    private function effectivePrice(Property $property): ?float
    {
        $price = is_numeric($property->price) ? (float) $property->price : null;
        $discount = is_numeric($property->discount_price) ? (float) $property->discount_price : null;
        if ($discount !== null && $discount > 0 && ($price === null || $discount < $price)) {
            return $discount;
        }
        return $price !== null && $price > 0 ? $price : null;
    }
}

