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
} 