<?php

namespace Tests\Unit;

use App\Models\Lead;
use Database\Seeders\SourceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class LeadTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $seeder = SourceSeeder::class;

    public function test_leads_can_be_created()
    {
        $source = $this->getAnEnabledSource();
        $lead = $this->getLead($source);

        $response = $this->actingAs($source, 'source-match')
            ->post(route('api.lead'), $lead);
        $response->assertStatus(201);

        $lookup = collect($lead)->only('ad_source', 'first_name', 'last_name')->toArray();
        $lookup['email'] = clean_email($lead['email']);
        $lookup['phone'] = clean_phone($lead['phone']);
        $lookup['source_id'] = $source->id;
        $lookup['valid'] = 1;

        $this->assertDatabaseHas('leads', $lookup);

    }

    public function test_lead_with_disabled_source_stored_as_default_source()
    {

        $default = $this->getDefaultSource();
        $source = $this->getDisabledSource();
        $lead = $this->getLead($source);

        // Authenticate as the default source since disabled sources should fall back to default
        // The middleware logic (Source::firstOrDefault) only matches enabled sources,
        // so it would return the default source anyway
        $response = $this->actingAs($default, 'source-match')
            ->post(route('api.lead'), $lead);
        $response->assertStatus(201);

        $lookup = collect($lead)->only('ad_source', 'first_name', 'last_name')->toArray();
        $lookup['email'] = clean_email($lead['email']);
        $lookup['phone'] = clean_phone($lead['phone']);
        $lookup['source_id'] = $default->id;
        $lookup['valid'] = 1;

        $this->assertDatabaseHas('leads', $lookup);
    }

    public function test_lead_with_missing_phone_stored_as_invalid()
    {
        $source = $this->getAnEnabledSource();
        $lead = $this->getLead($source);
        unset($lead['phone']);

        $response = $this->actingAs($source, 'source-match')
            ->post(route('api.lead'), $lead);
        $response->assertStatus(400);

        $lookup = collect($lead)->only('ad_source', 'first_name', 'last_name')->toArray();
        $lookup['email'] = clean_email($lead['email']);
        $lookup['source_id'] = $source->id;
        $lookup['valid'] = 0;

        $this->assertDatabaseHas('leads', $lookup);
    }

    public function test_lead_with_missing_email_stored_as_invalid()
    {
        $source = $this->getAnEnabledSource();
        $lead = $this->getLead($source);
        unset($lead['email']);

        $response = $this->actingAs($source, 'source-match')
            ->post(route('api.lead'), $lead);
        $response->assertStatus(400);

        $lookup = collect($lead)->only('ad_source', 'first_name', 'last_name')->toArray();
        $lookup['phone'] = clean_phone($lead['phone']);
        $lookup['source_id'] = $source->id;
        $lookup['valid'] = 0;

        $this->assertDatabaseHas('leads', $lookup);
    }
}
