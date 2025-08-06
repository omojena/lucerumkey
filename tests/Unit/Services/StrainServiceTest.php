<?php

namespace Tests\Unit\Services;

use App\Models\Strain;
use App\Models\Specie;
use App\Models\User;
use App\Services\StrainService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class StrainServiceTest extends TestCase
{
    use RefreshDatabase;

    protected StrainService $strainService;
    protected User $user;
    protected Specie $specie;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Disable foreign key constraints for SQLite testing
        if (config('database.default') === 'sqlite') {
            \DB::statement('PRAGMA foreign_keys = OFF');
        }
        
        $this->strainService = new StrainService();
        
        // Create a test user
        $this->user = User::factory()->create([
            'company_id' => 1
        ]);
        
        // Create a test specie
        $this->specie = Specie::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);
        
        Auth::login($this->user);
    }

    public function test_can_create_strain()
    {
        $data = [
            'name' => 'Test Strain',
            'specie_id' => $this->specie->id
        ];

        $strain = $this->strainService->createStrain($data, $this->user);

        $this->assertInstanceOf(Strain::class, $strain);
        $this->assertEquals('Test Strain', $strain->name);
        $this->assertEquals($this->specie->id, $strain->specie_id);
        $this->assertEquals($this->user->id, $strain->createdby);
        $this->assertEquals($this->user->company_id, $strain->ownercompany);
    }

    public function test_can_create_strain_without_specie()
    {
        $data = [
            'name' => 'Test Strain'
        ];

        $strain = $this->strainService->createStrain($data, $this->user);

        $this->assertInstanceOf(Strain::class, $strain);
        $this->assertEquals('Test Strain', $strain->name);
        $this->assertNull($strain->specie_id);
    }

    public function test_can_get_strain_by_id()
    {
        $strain = Strain::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false,
            'specie_id' => $this->specie->id
        ]);

        $foundStrain = $this->strainService->getStrainById($strain->id);

        $this->assertInstanceOf(Strain::class, $foundStrain);
        $this->assertEquals($strain->id, $foundStrain->id);
        $this->assertTrue($foundStrain->relationLoaded('specie'));
    }

    public function test_returns_null_for_deleted_strain()
    {
        $strain = Strain::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => true
        ]);

        $foundStrain = $this->strainService->getStrainById($strain->id);

        $this->assertNull($foundStrain);
    }

    public function test_can_update_strain()
    {
        $strain = Strain::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false,
            'specie_id' => $this->specie->id
        ]);

        $data = [
            'name' => 'Updated Strain',
            'specie_id' => $this->specie->id
        ];

        $updatedStrain = $this->strainService->updateStrain($strain, $data, $this->user);

        $this->assertEquals('Updated Strain', $updatedStrain->name);
        $this->assertEquals($this->user->id, $updatedStrain->lastupdatedby);
        $this->assertTrue($updatedStrain->relationLoaded('specie'));
    }

    public function test_can_delete_strain()
    {
        $strain = Strain::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $result = $this->strainService->deleteStrain($strain, $this->user);

        $this->assertTrue($result);
        
        $freshStrain = $strain->fresh();
        $this->assertEquals(1, $freshStrain->is_deleted, "Expected is_deleted to be 1, but got: " . var_export($freshStrain->is_deleted, true));
        $this->assertEquals($this->user->id, $freshStrain->lastupdatedby);
    }

    public function test_can_get_all_strains()
    {
        // Create multiple strains
        Strain::factory()->count(3)->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $strains = $this->strainService->getAllStrains(15);

        $this->assertEquals(3, $strains->count());
        $this->assertTrue($strains->first()->relationLoaded('specie'));
    }

    public function test_name_exists_check()
    {
        $strain = Strain::factory()->create([
            'name' => 'Existing Strain',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $exists = $this->strainService->nameExists('Existing Strain');

        $this->assertTrue($exists);
    }

    public function test_name_exists_excludes_current_record()
    {
        $strain = Strain::factory()->create([
            'name' => 'Test Strain',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $exists = $this->strainService->nameExists('Test Strain', $strain->id);

        $this->assertFalse($exists);
    }

    public function test_name_exists_returns_false_for_deleted_strain()
    {
        $strain = Strain::factory()->create([
            'name' => 'Deleted Strain',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => true
        ]);

        $exists = $this->strainService->nameExists('Deleted Strain');

        $this->assertFalse($exists);
    }

    public function test_can_get_strains_by_company()
    {
        // Create strains for different companies
        Strain::factory()->count(2)->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        Strain::factory()->create([
            'ownercompany' => 999, // Different company
            'is_deleted' => false
        ]);

        $strains = $this->strainService->getByCompany($this->user->company_id);

        $this->assertEquals(2, $strains->count());
        $this->assertTrue($strains->first()->relationLoaded('specie'));
    }

    public function test_can_get_strains_by_specie()
    {
        $specie2 = Specie::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        // Create strains for different species
        Strain::factory()->count(2)->create([
            'ownercompany' => $this->user->company_id,
            'specie_id' => $this->specie->id,
            'is_deleted' => false
        ]);

        Strain::factory()->create([
            'ownercompany' => $this->user->company_id,
            'specie_id' => $specie2->id,
            'is_deleted' => false
        ]);

        $strains = $this->strainService->getBySpecie($this->specie->id);

        $this->assertEquals(2, $strains->count());
        $this->assertEquals($this->specie->id, $strains->first()->specie_id);
    }

    public function test_company_filter_applied_correctly()
    {
        // Create strain for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $strain = Strain::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'is_deleted' => false
        ]);

        $foundStrain = $this->strainService->getStrainById($strain->id);

        $this->assertNull($foundStrain);
    }

    public function test_admin_user_can_access_all_companies()
    {
        // Create admin user
        $adminUser = User::factory()->create([
            'company_id' => 1,
            'role' => 4 // Admin role
        ]);
        
        Auth::login($adminUser);

        // Create strain for different company
        $otherCompany = 999;
        $strain = Strain::factory()->create([
            'ownercompany' => $otherCompany,
            'is_deleted' => false
        ]);

        $foundStrain = $this->strainService->getStrainById($strain->id);

        $this->assertNotNull($foundStrain);
        $this->assertEquals($strain->id, $foundStrain->id);
    }

    public function test_restricted_user_cannot_update_strain_from_different_company()
    {
        // Create strain for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $strain = Strain::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Updated Strain',
            'specie_id' => $this->specie->id
        ];

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Unauthorized access to update strain from different company');

        $this->strainService->updateStrain($strain, $data, $this->user);
    }

    public function test_restricted_user_cannot_delete_strain_from_different_company()
    {
        // Create strain for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $strain = Strain::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'is_deleted' => false
        ]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Unauthorized access to delete strain from different company');

        $this->strainService->deleteStrain($strain, $this->user);
    }

    public function test_admin_user_can_update_strain_from_any_company()
    {
        // Create admin user
        $adminUser = User::factory()->create([
            'company_id' => 1,
            'role' => 4 // Admin role
        ]);

        // Create strain for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $strain = Strain::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Updated Strain',
            'specie_id' => $this->specie->id
        ];

        // Temporarily authenticate as admin user
        Auth::login($adminUser);

        $updatedStrain = $this->strainService->updateStrain($strain, $data, $adminUser);

        $this->assertEquals('Updated Strain', $updatedStrain->name);
        $this->assertEquals($this->specie->id, $updatedStrain->specie_id);
    }

    public function test_admin_user_can_delete_strain_from_any_company()
    {
        // Create admin user
        $adminUser = User::factory()->create([
            'company_id' => 1,
            'role' => 4 // Admin role
        ]);

        // Create strain for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $strain = Strain::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'is_deleted' => false
        ]);

        // Temporarily authenticate as admin user
        Auth::login($adminUser);

        $result = $this->strainService->deleteStrain($strain, $adminUser);

        $this->assertTrue($result);
        $this->assertEquals(1, $strain->fresh()->is_deleted);
    }
} 