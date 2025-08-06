<?php

namespace Tests\Unit\Services;

use App\Models\Compound;
use App\Models\User;
use App\Services\CompoundService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class CompoundServiceTest extends TestCase
{
    use RefreshDatabase;

    protected CompoundService $compoundService;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Disable foreign key constraints for SQLite testing
        if (config('database.default') === 'sqlite') {
            \DB::statement('PRAGMA foreign_keys = OFF');
        }
        
        $this->compoundService = new CompoundService();
        
        // Create a test user
        $this->user = User::factory()->create([
            'company_id' => 1
        ]);
        
        Auth::login($this->user);
    }

    public function test_can_create_compound()
    {
        $data = [
            'name' => 'Test Compound',
            'description' => 'Test Description',
            'compound_class_id' => 1,
            'compound_subclass_id' => 1,
            'cas_number' => '123-45-6'
        ];

        $compound = $this->compoundService->createCompound($data, $this->user);

        $this->assertInstanceOf(Compound::class, $compound);
        $this->assertEquals('Test Compound', $compound->name);
        $this->assertEquals('Test Description', $compound->description);
        $this->assertEquals($this->user->id, $compound->createdby);
        $this->assertEquals($this->user->company_id, $compound->ownercompany);
    }

    public function test_can_get_compound_by_id()
    {
        $compound = Compound::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $foundCompound = $this->compoundService->getCompoundById($compound->id);

        $this->assertInstanceOf(Compound::class, $foundCompound);
        $this->assertEquals($compound->id, $foundCompound->id);
    }

    public function test_returns_null_for_deleted_compound()
    {
        $compound = Compound::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => true
        ]);

        $foundCompound = $this->compoundService->getCompoundById($compound->id);

        $this->assertNull($foundCompound);
    }

    public function test_can_update_compound()
    {
        $compound = Compound::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Updated Compound',
            'description' => 'Updated Description',
            'compound_class_id' => 1,
            'compound_subclass_id' => 1,
            'cas_number' => '456-78-9'
        ];

        $updatedCompound = $this->compoundService->updateCompound($compound, $data, $this->user);

        $this->assertEquals('Updated Compound', $updatedCompound->name);
        $this->assertEquals('Updated Description', $updatedCompound->description);
        $this->assertEquals($this->user->id, $updatedCompound->lastupdatedby);
    }

    public function test_can_delete_compound()
    {
        $compound = Compound::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $result = $this->compoundService->deleteCompound($compound, $this->user);

        $this->assertTrue($result);
        $this->assertEquals(1, $compound->fresh()->is_deleted);
    }

    public function test_name_exists_check()
    {
        Compound::factory()->create([
            'name' => 'Existing Compound',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $this->assertTrue($this->compoundService->nameExists('Existing Compound'));
        $this->assertFalse($this->compoundService->nameExists('Non-existing Compound'));
    }

    public function test_name_exists_excludes_current_record()
    {
        $compound = Compound::factory()->create([
            'name' => 'Test Compound',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $this->assertFalse($this->compoundService->nameExists('Test Compound', $compound->id));
    }

    public function test_can_search_compounds()
    {
        $this->user->update(['role' => 1]); // Ensure user has restricted role
        $this->actingAs($this->user);

        Compound::truncate(); // Clear existing records

        Compound::create([
            'name' => 'Test Organic Compound',
            'description' => 'Test Description',
            'compoundclass_id' => 1,
            'compoundsubclass_id' => 1,
            'casregistrynumber' => '123-45-6',
            'abusepotential' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        Compound::create([
            'name' => 'Test Inorganic Compound',
            'description' => 'Test Description',
            'compoundclass_id' => 1,
            'compoundsubclass_id' => 1,
            'casregistrynumber' => '456-78-9',
            'abusepotential' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $results = $this->compoundService->searchCompounds('Test Organic Compound');

        $this->assertEquals(1, $results->count());
        $this->assertEquals('Test Organic Compound', $results->first()->name);
    }

    public function test_company_filter_applied_correctly()
    {
        // Create compound for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $compound = Compound::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'is_deleted' => false
        ]);

        $foundCompound = $this->compoundService->getCompoundById($compound->id);

        $this->assertNull($foundCompound);
    }

    public function test_admin_user_can_access_all_companies()
    {
        // Create admin user
        $adminUser = User::factory()->create([
            'company_id' => 1,
            'role' => 4 // Admin role
        ]);
        
        Auth::login($adminUser);

        // Create compound for different company
        $otherCompany = 999;
        $compound = Compound::factory()->create([
            'ownercompany' => $otherCompany,
            'is_deleted' => false
        ]);

        $foundCompound = $this->compoundService->getCompoundById($compound->id);

        $this->assertNotNull($foundCompound);
        $this->assertEquals($compound->id, $foundCompound->id);
    }

    public function test_admin_user_can_update_compound_from_any_company()
    {
        // Create admin user
        $adminUser = User::factory()->create([
            'company_id' => 1,
            'role' => 4 // Admin role
        ]);

        // Create compound for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $compound = Compound::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Updated Compound',
            'description' => 'Updated Description',
            'compound_class_id' => 1,
            'compound_subclass_id' => 1,
            'cas_number' => '456-78-9'
        ];

        // Temporarily authenticate as admin user
        Auth::login($adminUser);

        $updatedCompound = $this->compoundService->updateCompound($compound, $data, $adminUser);

        $this->assertEquals('Updated Compound', $updatedCompound->name);
        $this->assertEquals('Updated Description', $updatedCompound->description);
    }

    public function test_admin_user_can_delete_compound_from_any_company()
    {
        // Create admin user
        $adminUser = User::factory()->create([
            'company_id' => 1,
            'role' => 4 // Admin role
        ]);

        // Create compound for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $compound = Compound::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'is_deleted' => false
        ]);

        // Temporarily authenticate as admin user
        Auth::login($adminUser);

        $result = $this->compoundService->deleteCompound($compound, $adminUser);

        $this->assertTrue($result);
        $this->assertEquals(1, $compound->fresh()->is_deleted);
    }
} 