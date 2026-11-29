<?php

namespace Tests\Feature;

use App\Models\Property;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertySlugTest extends TestCase
{
    use RefreshDatabase;

    public function test_slug_is_generated_from_title(): void
    {
        $property = Property::factory()->create([
            'title' => 'Современная квартира в центре',
        ]);

        $this->assertSame('sovremennaia-kvartira-v-centre', $property->slug);
    }

    public function test_property_page_uses_slug_instead_of_id(): void
    {
        $property = Property::factory()->create();

        $this->get(route('catalog.show', $property))->assertOk();
        $this->get('/catalog/'.$property->id)->assertNotFound();
    }

    public function test_seeder_creates_slugs(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(
            'sovremennaia-kvartira-v-centre',
            Property::where('title', 'Современная квартира в центре')->value('slug'),
        );
        $this->assertSame(0, Property::whereNull('slug')->count());
    }
}
