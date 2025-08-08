<?php

namespace Tests\Unit\Services;

use App\Models\Specie;
use App\Models\User;
use App\Services\SpecieService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SpecieServiceTest extends TestCase
{
    use RefreshDatabase;

    protected SpecieService $specieService;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Disable foreign key constraints for SQLite testing
        if (config('database.default') === 'sqlite') {
            \DB::statement('PRAGMA foreign_keys = OFF');
        }
        
        $this->specieService = new SpecieService();
        
        // Create a test user
        $this->user = User::factory()->create([
            'company_id' => 1
        ]);
        
        Auth::login($this->user);
    }

    public function test_can_create_specie()
    {
        $data = [
            'name' => 'Test Specie',
            'description' => 'Test Description'
        ];

        $specie = $this->specieService->createSpecie($data, $this->user);

        $this->assertInstanceOf(Specie::class, $specie);
        $this->assertEquals('Test Specie', $specie->name);
        $this->assertEquals('Test Description', $specie->description);
        $this->assertEquals($this->user->id, $specie->createdby);
        $this->assertEquals($this->user->company_id, $specie->ownercompany);
    }

    public function test_can_get_specie_by_id()
    {
        $specie = Specie::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $foundSpecie = $this->specieService->getSpecieById($specie->id);

        $this->assertInstanceOf(Specie::class, $foundSpecie);
        $this->assertEquals($specie->id, $foundSpecie->id);
    }

    public function test_returns_null_for_deleted_specie()
    {
        $specie = Specie::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => true
        ]);

        $foundSpecie = $this->specieService->getSpecieById($specie->id);

        $this->assertNull($foundSpecie);
    }

    public function test_can_update_specie()
    {
        $specie = Specie::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Updated Specie',
            'description' => 'Updated Description'
        ];

        $updatedSpecie = $this->specieService->updateSpecie($specie, $data, $this->user);

        $this->assertEquals('Updated Specie', $updatedSpecie->name);
        $this->assertEquals('Updated Description', $updatedSpecie->description);
        $this->assertEquals($this->user->id, $updatedSpecie->lastupdatedby);
    }

    public function test_can_delete_specie()
    {
        $specie = Specie::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $result = $this->specieService->deleteSpecie($specie, $this->user);

        $this->assertTrue($result);
        
        $freshSpecie = $specie->fresh();
        $this->assertEquals(1, $freshSpecie->is_deleted, "Expected is_deleted to be 1, but got: " . var_export($freshSpecie->is_deleted, true));
    }

    public function test_name_exists_check()
    {
        Specie::factory()->create([
            'name' => 'Existing Specie',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $this->assertTrue($this->specieService->nameExists('Existing Specie'));
        $this->assertFalse($this->specieService->nameExists('Non-existing Specie'));
    }

    public function test_name_exists_excludes_current_record()
    {
        $specie = Specie::factory()->create([
            'name' => 'Test Specie',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $this->assertFalse($this->specieService->nameExists('Test Specie', $specie->id));
    }

    public function test_can_get_all_species()
    {
        // Create multiple species for the user's company
        Specie::factory()->count(3)->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        // Create species for different company
        Specie::factory()->create([
            'ownercompany' => 999,
            'is_deleted' => false
        ]);

        $species = $this->specieService->getAllSpecies(10);

        $this->assertEquals(3, $species->count());
        $this->assertEquals(3, $species->total());
    }

    public function test_company_filter_applied_correctly()
    {
        // Create species for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $specie = Specie::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'is_deleted' => false
        ]);

        $foundSpecie = $this->specieService->getSpecieById($specie->id);

        $this->assertNull($foundSpecie);
    }

    public function test_admin_user_can_access_all_companies()
    {
        // Create admin user
        $adminUser = User::factory()->create([
            'company_id' => 1,
            'role' => 4 // Admin role
        ]);
        
        Auth::login($adminUser);

        // Create species for different company
        $otherCompany = 999;
        $specie = Specie::factory()->create([
            'ownercompany' => $otherCompany,
            'is_deleted' => false
        ]);

        $foundSpecie = $this->specieService->getSpecieById($specie->id);

        $this->assertNotNull($foundSpecie);
        $this->assertEquals($specie->id, $foundSpecie->id);
    }

    public function test_admin_user_can_update_specie_from_any_company()
    {
        // Create admin user
        $adminUser = User::factory()->create([
            'company_id' => 1,
            'role' => 4 // Admin role
        ]);

        // Create species for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $specie = Specie::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Updated Specie',
            'description' => 'Updated Description'
        ];

        // Temporarily authenticate as admin user
        Auth::login($adminUser);

        $updatedSpecie = $this->specieService->updateSpecie($specie, $data, $adminUser);

        $this->assertEquals('Updated Specie', $updatedSpecie->name);
        $this->assertEquals('Updated Description', $updatedSpecie->description);
    }

    public function test_admin_user_can_delete_specie_from_any_company()
    {
        // Create admin user
        $adminUser = User::factory()->create([
            'company_id' => 1,
            'role' => 4 // Admin role
        ]);

        // Create species for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $specie = Specie::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'is_deleted' => false
        ]);

        // Temporarily authenticate as admin user
        Auth::login($adminUser);

        $result = $this->specieService->deleteSpecie($specie, $adminUser);

        $this->assertTrue($result);
        $this->assertEquals(1, $specie->fresh()->is_deleted);
    }

    public function test_can_get_species_by_company()
    {
        // Create species for user's company
        Specie::factory()->count(2)->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        // Create species for different company
        Specie::factory()->create([
            'ownercompany' => 999,
            'is_deleted' => false
        ]);

        $species = $this->specieService->getByCompany($this->user->company_id);

        $this->assertEquals(2, $species->count());
    }

    public function test_can_get_species_by_company_including_deleted()
    {
        // Create active and deleted species
        Specie::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);
        
        Specie::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => true
        ]);

        $species = $this->specieService->getByCompany($this->user->company_id, true);

        $this->assertEquals(2, $species->count());
    }
} 