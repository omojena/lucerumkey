<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class CompanyTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $user;
    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        // Disable JwtMiddleware for tests
        $this->withoutMiddleware([\App\Http\Middleware\JwtMiddleware::class]);

        // Create test company
        $this->company = Company::factory()->create();

        // Create test user associated to company
        $this->user = User::factory()->create([
            'company_id' => $this->company->id,
            'role' => 1 // Restricted user
        ]);

        $this->actingAs($this->user);
    }

    /** @test */
    public function get_all(): void
    {
        Company::factory()->count(2)->create();

        $response = $this->get('/api/v1/company');

        $response->assertStatus(200);
    }

    /** @test */
    public function created_company(): void
    {
        $data = [
            'companyname'       => $this->faker->unique()->company,
            'countryoforigin'   => $this->faker->country,
            'address'           => $this->faker->address,
            'registeringcode'   => $this->faker->unique()->regexify('[A-Z]{2}[0-9]{6}'),
        ];
        $response = $this->post('/api/v1/company', $data);

        $response->assertStatus(201);
    }

    /** @test */
    public function get_company_by_id(): void
    {
        $company = Company::factory()->create();

        $response = $this->get('/api/v1/company/' . $company->id);

        $response->assertStatus(200);
    }

    /** @test */
    public function update_company(): void
    {
        $company = Company::factory()->create();

        $data = [
            'companyname'       => $this->faker->unique()->company,
            'countryoforigin'   => $this->faker->country,
            'address'           => $this->faker->address,
            'registeringcode'   => $this->faker->unique()->regexify('[A-Z]{2}[0-9]{6}')
        ];
        $response = $this->put('/api/v1/company/' . $company->id, $data);
        $response->assertStatus(200);
    }

    /** @test */
    public function deleted_company(): void
    {
        $company = Company::factory()->create();

        $response = $this->put('/api/v1/company_delete/' . $company->id);

        $response->assertStatus(200);
    }
}
