<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Support\CatalogCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CatalogPayloadCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.ssr.enabled' => false]);

        Cache::setDefaultDriver('database');
        Cache::store('database')->flush();
    }

    public function test_catalog_index_payload_is_cached_as_plain_arrays(): void
    {
        Property::factory()->create(['is_active' => true, 'published_at' => now()]);

        $this->get('/catalog')->assertOk();
        $this->get('/catalog')->assertOk();

        $cached = Cache::store('database')->get(CatalogCache::CATALOG_INDEX_KEY);

        $this->assertIsArray($cached);
        $this->assertIsArray($cached['properties']);
        $this->assertCount(1, $cached['properties']);
        $this->assertIsArray($cached['properties'][0]);
    }

    public function test_home_payload_is_cached_as_plain_arrays(): void
    {
        Property::factory()->create(['is_active' => true, 'published_at' => now()]);

        $this->get('/')->assertOk();
        $this->get('/')->assertOk();

        $cached = Cache::store('database')->get(CatalogCache::HOME_KEY);

        $this->assertIsArray($cached);
        $this->assertIsArray($cached['featuredProperties']);
        $this->assertIsArray($cached['popularCities']);
        $this->assertIsArray($cached['statistics']);
    }
}
