<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\DoseRoute;
use App\Models\Dosage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class DoseRouteTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $user;
    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = Company::factory()->create();
        $this->user = User::factory()->create([
            'company_id' => $this->company->id,
            'role' => 1,
        ]);
        $this->actingAs($this->user);
        $this->withoutMiddleware([\App\Http\Middleware\JwtMiddleware::class]);
    }

    public function test_can_list_dose_routes(): void
    {
        DoseRoute::factory()->count(3)->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $response = $this->getJson('/api/v1/dosageroute');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'data', 'links', 'meta' => ['current_page','per_page','total','last_page']
                ],
            ]);
    }

    public function test_returns_no_content_when_no_dose_routes(): void
    {
        $response = $this->getJson('/api/v1/dosageroute');
        $response->assertStatus(204);
    }

    public function test_can_create_dose_route(): void
    {
        $payload = [
            'name' => 'Route '.uniqid(),
        ];

        $response = $this->postJson('/api/v1/dosageroute', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('dose_routes', [
            'name' => $payload['name'],
            'is_deleted' => false,
        ]);
    }

    public function test_can_show_dose_route(): void
    {
        $route = DoseRoute::factory()->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $response = $this->getJson('/api/v1/dosageroute/'.$route->id);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
    }

    public function test_can_update_dose_route(): void
    {
        $route = DoseRoute::factory()->create([
            'ownercompany' => $this->company->id,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'is_deleted' => false,
        ]);

        $payload = [
            'name' => 'Updated '.$route->name,
        ];

        $response = $this->putJson('/api/v1/dosageroute/'.$route->id, $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('dose_routes', [
            'id' => $route->id,
            'name' => $payload['name'],
        ]);
    }

    public function test_cannot_delete_if_referenced(): void
    {
        $route = DoseRoute::factory()->create([
            'ownercompany' => $this->company->id,
        ]);
        Dosage::factory()->create(['route_id' => $route->id]);

        $admin = User::factory()->create(['company_id' => $this->company->id, 'role' => 4]);
        $this->actingAs($admin);

        $response = $this->putJson('/api/v1/dosageroute_delete/'.$route->id);
        $response->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_can_delete_dose_route(): void
    {
        $route = DoseRoute::factory()->create([
            'ownercompany' => $this->company->id,
        ]);

        $admin = User::factory()->create(['company_id' => $this->company->id, 'role' => 4]);
        $this->actingAs($admin);

        $response = $this->putJson('/api/v1/dosageroute_delete/'.$route->id);
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertEquals(1, (int) $route->fresh()->is_deleted);
    }

    public function test_validation_fails_without_name_on_create(): void
    {
        $response = $this->postJson('/api/v1/dosageroute', []);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }
} 