<?php

namespace Tests\Unit\Services;

use App\Models\CompoundClass;
use App\Models\CompoundSubclass;
use App\Models\Company;
use App\Models\User;
use App\Services\CompoundSubclassService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class CompoundSubclassServiceTest extends TestCase
{
    use RefreshDatabase;

    protected CompoundSubclassService $compoundSubclassService;
    protected User $user;
    protected Company $company;
    protected CompoundClass $compoundClass;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Disable foreign key constraints for SQLite testing
        if (config('database.default') === 'sqlite') {
            \DB::statement('PRAGMA foreign_keys = OFF');
        }
        
        $this->compoundSubclassService = new CompoundSubclassService();
        
        // Create a company first
        $this->company = Company::factory()->create();
        
        // Create a compound class
        $this->compoundClass = CompoundClass::factory()->create([
            'ownercompany' => $this->company->id
        ]);
        
        // Create a test user
        $this->user = User::factory()->create([
            'company_id' => $this->company->id
        ]);
        
        $this->actingAs($this->user);
    }

    public function test_can_create_compound_subclass()
    {
        $data = [
            'name' => 'Test Compound Subclass',
            'description' => 'Test Description',
            'compoundclass_id' => $this->compoundClass->id
        ];

        $compoundSubclass = $this->compoundSubclassService->createCompoundSubclass($data, $this->user);

        $this->assertInstanceOf(CompoundSubclass::class, $compoundSubclass);
        $this->assertEquals('Test Compound Subclass', $compoundSubclass->name);
        $this->assertEquals('Test Description', $compoundSubclass->description);
        $this->assertEquals($this->compoundClass->id, $compoundSubclass->compoundclass_id);
        $this->assertEquals($this->user->id, $compoundSubclass->createdby);
        $this->assertEquals($this->user->company_id, $compoundSubclass->ownercompany);
    }

    public function test_can_create_compound_subclass_without_description()
    {
        $data = [
            'name' => 'Test Compound Subclass',
            'compoundclass_id' => $this->compoundClass->id
        ];

        $compoundSubclass = $this->compoundSubclassService->createCompoundSubclass($data, $this->user);

        $this->assertInstanceOf(CompoundSubclass::class, $compoundSubclass);
        $this->assertEquals('Test Compound Subclass', $compoundSubclass->name);
        $this->assertNull($compoundSubclass->description);
    }

    public function test_can_get_compound_subclass_by_id()
    {
        $compoundSubclass = CompoundSubclass::factory()->create([
            'ownercompany' => $this->company->id,
            'compoundclass_id' => $this->compoundClass->id,
            'is_deleted' => false
        ]);

        $foundCompoundSubclass = $this->compoundSubclassService->getCompoundSubclassById($compoundSubclass->id);

        $this->assertInstanceOf(CompoundSubclass::class, $foundCompoundSubclass);
        $this->assertEquals($compoundSubclass->id, $foundCompoundSubclass->id);
    }

    public function test_returns_null_for_deleted_compound_subclass()
    {
        $compoundSubclass = CompoundSubclass::factory()->create([
            'ownercompany' => $this->company->id,
            'compoundclass_id' => $this->compoundClass->id,
            'is_deleted' => true
        ]);

        $foundCompoundSubclass = $this->compoundSubclassService->getCompoundSubclassById($compoundSubclass->id);

        $this->assertNull($foundCompoundSubclass);
    }

    public function test_can_update_compound_subclass()
    {
        $compoundSubclass = CompoundSubclass::factory()->create([
            'ownercompany' => $this->company->id,
            'compoundclass_id' => $this->compoundClass->id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Updated Compound Subclass',
            'description' => 'Updated Description',
            'compoundclass_id' => $this->compoundClass->id
        ];

        $updatedCompoundSubclass = $this->compoundSubclassService->updateCompoundSubclass($compoundSubclass, $data, $this->user);

        $this->assertEquals('Updated Compound Subclass', $updatedCompoundSubclass->name);
        $this->assertEquals('Updated Description', $updatedCompoundSubclass->description);
        $this->assertEquals($this->user->id, $updatedCompoundSubclass->lastupdatedby);
    }

    public function test_can_delete_compound_subclass()
    {
        $compoundSubclass = CompoundSubclass::factory()->create([
            'ownercompany' => $this->company->id,
            'compoundclass_id' => $this->compoundClass->id,
            'is_deleted' => false
        ]);

        $result = $this->compoundSubclassService->deleteCompoundSubclass($compoundSubclass, $this->user);

        $this->assertTrue($result);
        $this->assertEquals(1, $compoundSubclass->fresh()->is_deleted);
    }

    public function test_can_get_all_compound_subclasses()
    {
        CompoundSubclass::factory()->count(3)->create([
            'ownercompany' => $this->company->id,
            'compoundclass_id' => $this->compoundClass->id,
            'is_deleted' => false
        ]);

        $compoundSubclasses = $this->compoundSubclassService->getAllCompoundSubclasses();

        $this->assertEquals(3, $compoundSubclasses->count());
    }

    public function test_name_exists_check()
    {
        CompoundSubclass::factory()->create([
            'name' => 'Test Name',
            'ownercompany' => $this->company->id,
            'compoundclass_id' => $this->compoundClass->id,
            'is_deleted' => false
        ]);

        $this->assertTrue($this->compoundSubclassService->nameExists('Test Name'));
        $this->assertFalse($this->compoundSubclassService->nameExists('Non Existent Name'));
    }

    public function test_name_exists_excludes_current_record()
    {
        $compoundSubclass = CompoundSubclass::factory()->create([
            'name' => 'Test Name',
            'ownercompany' => $this->company->id,
            'compoundclass_id' => $this->compoundClass->id,
            'is_deleted' => false
        ]);

        $this->assertFalse($this->compoundSubclassService->nameExists('Test Name', $compoundSubclass->id));
    }

    public function test_name_exists_returns_false_for_deleted_compound_subclass()
    {
        CompoundSubclass::factory()->create([
            'name' => 'Test Name',
            'ownercompany' => $this->company->id,
            'compoundclass_id' => $this->compoundClass->id,
            'is_deleted' => true
        ]);

        $this->assertFalse($this->compoundSubclassService->nameExists('Test Name'));
    }

    public function test_can_get_compound_subclasses_by_company()
    {
        CompoundSubclass::factory()->count(2)->create([
            'ownercompany' => $this->company->id,
            'compoundclass_id' => $this->compoundClass->id,
            'is_deleted' => false
        ]);

        CompoundSubclass::factory()->create([
            'ownercompany' => 999,
            'compoundclass_id' => $this->compoundClass->id,
            'is_deleted' => false
        ]);

        $compoundSubclasses = $this->compoundSubclassService->getByCompany($this->company->id);

        $this->assertEquals(2, $compoundSubclasses->count());
    }

    public function test_can_get_compound_subclasses_by_compound_class()
    {
        $anotherCompoundClass = CompoundClass::factory()->create([
            'ownercompany' => $this->company->id
        ]);

        CompoundSubclass::factory()->count(2)->create([
            'ownercompany' => $this->company->id,
            'compoundclass_id' => $this->compoundClass->id,
            'is_deleted' => false
        ]);

        CompoundSubclass::factory()->create([
            'ownercompany' => $this->company->id,
            'compoundclass_id' => $anotherCompoundClass->id,
            'is_deleted' => false
        ]);

        $compoundSubclasses = $this->compoundSubclassService->getByCompoundClass($this->compoundClass->id);

        $this->assertEquals(2, $compoundSubclasses->count());
    }

    public function test_can_search_compound_subclasses_by_name()
    {
        // Ensure user has restricted role (not admin)
        $this->user->update(['role' => 1]);
        $this->actingAs($this->user);

        // Clear any existing compound subclasses
        CompoundSubclass::truncate();

        // Create compound subclasses with specific names
        CompoundSubclass::create([
            'name' => 'Test Organic Subclass',
            'description' => 'Test Description',
            'compoundclass_id' => $this->compoundClass->id,
            'uid' => \Illuminate\Support\Facades\Hash::make('Test Organic Subclass' . time()),
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        CompoundSubclass::create([
            'name' => 'Test Inorganic Subclass',
            'description' => 'Test Description',
            'compoundclass_id' => $this->compoundClass->id,
            'uid' => \Illuminate\Support\Facades\Hash::make('Test Inorganic Subclass' . time()),
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        $results = $this->compoundSubclassService->searchByName('Test Organic Subclass');

        $this->assertEquals(1, $results->count());
        $this->assertEquals('Test Organic Subclass', $results->first()->name);
    }

    public function test_company_filter_applied_correctly()
    {
        // Create compound subclass for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $compoundSubclass = CompoundSubclass::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'compoundclass_id' => $this->compoundClass->id,
            'is_deleted' => false
        ]);

        $foundCompoundSubclass = $this->compoundSubclassService->getCompoundSubclassById($compoundSubclass->id);

        $this->assertNull($foundCompoundSubclass);
    }

    public function test_admin_user_can_access_all_companies()
    {
        // Create admin user
        $adminUser = User::factory()->create([
            'company_id' => 1,
            'role' => 4 // Admin role
        ]);
        
        Auth::login($adminUser);

        // Create compound subclass for different company
        $otherCompany = 999;
        $compoundSubclass = CompoundSubclass::factory()->create([
            'ownercompany' => $otherCompany,
            'compoundclass_id' => $this->compoundClass->id,
            'is_deleted' => false
        ]);

        $foundCompoundSubclass = $this->compoundSubclassService->getCompoundSubclassById($compoundSubclass->id);

        $this->assertNotNull($foundCompoundSubclass);
        $this->assertEquals($compoundSubclass->id, $foundCompoundSubclass->id);
    }

    public function test_restricted_user_cannot_update_compound_subclass_from_different_company()
    {
        // Create compound subclass for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $compoundSubclass = CompoundSubclass::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'compoundclass_id' => $this->compoundClass->id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Updated Compound Subclass',
            'description' => 'Updated Description',
            'compoundclass_id' => $this->compoundClass->id
        ];

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Unauthorized access to update compound subclass from different company');

        $this->compoundSubclassService->updateCompoundSubclass($compoundSubclass, $data, $this->user);
    }

    public function test_restricted_user_cannot_delete_compound_subclass_from_different_company()
    {
        // Create compound subclass for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $compoundSubclass = CompoundSubclass::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'compoundclass_id' => $this->compoundClass->id,
            'is_deleted' => false
        ]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Unauthorized access to delete compound subclass from different company');

        $this->compoundSubclassService->deleteCompoundSubclass($compoundSubclass, $this->user);
    }

    public function test_admin_user_can_update_compound_subclass_from_any_company()
    {
        // Create admin user
        $adminUser = User::factory()->create([
            'company_id' => 1,
            'role' => 4 // Admin role
        ]);

        // Create compound subclass for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $compoundSubclass = CompoundSubclass::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'compoundclass_id' => $this->compoundClass->id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Updated Compound Subclass',
            'description' => 'Updated Description',
            'compoundclass_id' => $this->compoundClass->id
        ];

        // Temporarily authenticate as admin user
        Auth::login($adminUser);

        $updatedCompoundSubclass = $this->compoundSubclassService->updateCompoundSubclass($compoundSubclass, $data, $adminUser);

        $this->assertEquals('Updated Compound Subclass', $updatedCompoundSubclass->name);
        $this->assertEquals('Updated Description', $updatedCompoundSubclass->description);
    }

    public function test_admin_user_can_delete_compound_subclass_from_any_company()
    {
        // Create admin user
        $adminUser = User::factory()->create([
            'company_id' => 1,
            'role' => 4 // Admin role
        ]);

        // Create compound subclass for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $compoundSubclass = CompoundSubclass::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'compoundclass_id' => $this->compoundClass->id,
            'is_deleted' => false
        ]);

        // Temporarily authenticate as admin user
        Auth::login($adminUser);

        $result = $this->compoundSubclassService->deleteCompoundSubclass($compoundSubclass, $adminUser);

        $this->assertTrue($result);
        $this->assertEquals(1, $compoundSubclass->fresh()->is_deleted);
    }
} 