<?php

namespace Tests\Feature;

use App\Models\Contact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_lead_stores_contact(): void
    {
        $response = $this->post(route('leads.store'), [
            'name' => 'Anna',
            'email' => 'anna@example.com',
            'phone' => '+7 (999) 123-45-67',
            'message' => 'Ищу квартиру до 10 млн',
            'consent' => true,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('contacts', [
            'kind' => Contact::KIND_LEAD,
            'name' => 'Anna',
            'email' => 'anna@example.com',
            'phone' => '+79991234567',
            'message' => 'Ищу квартиру до 10 млн',
            'source' => 'home',
            'status' => Contact::STATUS_NEW,
            'consent' => true,
        ]);
    }

    public function test_lead_requires_consent(): void
    {
        $this->post(route('leads.store'), [
            'name' => 'Anna',
            'email' => 'anna@example.com',
            'message' => 'Ищу квартиру',
        ])->assertSessionHasErrors('consent');

        $this->assertDatabaseMissing('contacts', ['email' => 'anna@example.com']);
    }

    public function test_lead_requires_email_or_phone(): void
    {
        $this->post(route('leads.store'), [
            'name' => 'Anna',
            'message' => 'Ищу квартиру',
            'consent' => true,
        ])->assertSessionHasErrors(['email', 'phone']);

        $this->assertDatabaseCount('contacts', 0);
    }

    public function test_lead_can_be_sent_without_message(): void
    {
        $response = $this->post(route('leads.store'), [
            'name' => 'Anna',
            'email' => 'anna-no-message@example.com',
            'consent' => true,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('contacts', [
            'kind' => Contact::KIND_LEAD,
            'email' => 'anna-no-message@example.com',
            'message' => null,
        ]);
    }

    public function test_legal_pages_can_be_rendered(): void
    {
        $this->get(route('privacy'))->assertOk();
        $this->get(route('cookies'))->assertOk();
    }
}
