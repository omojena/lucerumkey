<?php

namespace Tests\Unit\Services;

use App\Models\CompoundClass;
use App\Models\Company;
use App\Models\User;
use App\Services\CompoundClassService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class CompoundClassServiceTest extends TestCase
{
    use RefreshDatabase;

    protected CompoundClassService $compoundClassService;
    protected User $user;
    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Disable foreign key constraints for SQLite testing
        if (config('database.default') === 'sqlite') {
            \DB::statement('PRAGMA foreign_keys = OFF');
        }
        
        $this->compoundClassService = new CompoundClassService();
        
        // Create a company first
        $this->company = Company::factory()->create();
        
        // Create a test user
        $this->user = User::factory()->create([
            'company_id' => $this->company->id
        ]);
        
        $this->actingAs($this->user);
    }

    public function test_can_create_compound_class()
    {
        $data = [
            'name' => 'Test Compound Class',
            'description' => 'Test Description'
        ];

        $compoundClass = $this->compoundClassService->createCompoundClass($data, $this->user);

        $this->assertInstanceOf(CompoundClass::class, $compoundClass);
        $this->assertEquals('Test Compound Class', $compoundClass->name);
        $this->assertEquals('Test Description', $compoundClass->description);
        $this->assertEquals($this->user->id, $compoundClass->createdby);
        $this->assertEquals($this->user->company_id, $compoundClass->ownercompany);
    }

    public function test_can_create_compound_class_without_description()
    {
        $data = [
            'name' => 'Test Compound Class'
        ];

        $compoundClass = $this->compoundClassService->createCompoundClass($data, $this->user);

        $this->assertInstanceOf(CompoundClass::class, $compoundClass);
        $this->assertEquals('Test Compound Class', $compoundClass->name);
        $this->assertNull($compoundClass->description);
    }

    public function test_can_get_compound_class_by_id()
    {
        $compoundClass = CompoundClass::factory()->create([
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        $foundCompoundClass = $this->compoundClassService->getCompoundClassById($compoundClass->id);

        $this->assertInstanceOf(CompoundClass::class, $foundCompoundClass);
        $this->assertEquals($compoundClass->id, $foundCompoundClass->id);
    }

    public function test_returns_null_for_deleted_compound_class()
    {
        $compoundClass = CompoundClass::factory()->create([
            'ownercompany' => $this->company->id,
            'is_deleted' => true
        ]);

        $foundCompoundClass = $this->compoundClassService->getCompoundClassById($compoundClass->id);

        $this->assertNull($foundCompoundClass);
    }

    public function test_can_update_compound_class()
    {
        $compoundClass = CompoundClass::factory()->create([
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Updated Compound Class',
            'description' => 'Updated Description'
        ];

        $updatedCompoundClass = $this->compoundClassService->updateCompoundClass($compoundClass, $data, $this->user);

        $this->assertEquals('Updated Compound Class', $updatedCompoundClass->name);
        $this->assertEquals('Updated Description', $updatedCompoundClass->description);
        $this->assertEquals($this->user->id, $updatedCompoundClass->lastupdatedby);
    }

    public function test_can_delete_compound_class()
    {
        $compoundClass = CompoundClass::factory()->create([
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        $result = $this->compoundClassService->deleteCompoundClass($compoundClass, $this->user);

        $this->assertTrue($result);
        $this->assertEquals(1, $compoundClass->fresh()->is_deleted);
    }

    public function test_can_get_all_compound_classes()
    {
        CompoundClass::factory()->count(3)->create([
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        $compoundClasses = $this->compoundClassService->getAllCompoundClasses();

        $this->assertEquals(3, $compoundClasses->count());
    }

    public function test_name_exists_check()
    {
        CompoundClass::factory()->create([
            'name' => 'Test Name',
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        $this->assertTrue($this->compoundClassService->nameExists('Test Name'));
        $this->assertFalse($this->compoundClassService->nameExists('Non Existent Name'));
    }

    public function test_name_exists_excludes_current_record()
    {
        $compoundClass = CompoundClass::factory()->create([
            'name' => 'Test Name',
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        $this->assertFalse($this->compoundClassService->nameExists('Test Name', $compoundClass->id));
    }

    public function test_name_exists_returns_false_for_deleted_compound_class()
    {
        CompoundClass::factory()->create([
            'name' => 'Test Name',
            'ownercompany' => $this->company->id,
            'is_deleted' => true
        ]);

        $this->assertFalse($this->compoundClassService->nameExists('Test Name'));
    }

    public function test_can_get_compound_classes_by_company()
    {
        CompoundClass::factory()->count(2)->create([
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        CompoundClass::factory()->create([
            'ownercompany' => 999,
            'is_deleted' => false
        ]);

        $compoundClasses = $this->compoundClassService->getByCompany($this->company->id);

        $this->assertEquals(2, $compoundClasses->count());
    }

    public function test_can_search_compound_classes_by_name()
    {
        // Ensure user has restricted role (not admin)
        $this->user->update(['role' => 1]);
        Auth::login($this->user);

        // Clear any existing compound classes
        CompoundClass::truncate();

        // Create compound classes with completely different names
        CompoundClass::create([
            'name' => 'Test Organic',
            'description' => 'Test Description',
            'uid' => \Illuminate\Support\Facades\Hash::make('Test Organic' . time()),
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        CompoundClass::create([
            'name' => 'Test Inorganic',
            'description' => 'Test Description',
            'uid' => \Illuminate\Support\Facades\Hash::make('Test Inorganic' . time()),
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'ownercompany' => $this->company->id,
            'is_deleted' => false
        ]);

        // Create a compound class for a different company
        CompoundClass::create([
            'name' => 'Test Organic Other Company',
            'description' => 'Test Description',
            'uid' => \Illuminate\Support\Facades\Hash::make('Test Organic Other Company' . time()),
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id,
            'ownercompany' => 999, // Different company
            'is_deleted' => false
        ]);

        $results = $this->compoundClassService->searchByName('Test Organic');

        // Debug: print the names of found records
        foreach ($results as $result) {
            echo "Found: " . $result->name . " (Company: " . $result->ownercompany . ")\n";
        }

        $this->assertEquals(1, $results->count());
        $this->assertEquals('Test Organic', $results->first()->name);
    }

    public function test_company_filter_applied_correctly()
    {
        // Create compound class for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $compoundClass = CompoundClass::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'is_deleted' => false
        ]);

        $foundCompoundClass = $this->compoundClassService->getCompoundClassById($compoundClass->id);

        $this->assertNull($foundCompoundClass);
    }

    public function test_admin_user_can_access_all_companies()
    {
        // Create admin user
        $adminUser = User::factory()->create([
            'company_id' => 1,
            'role' => 4 // Admin role
        ]);
        
        Auth::login($adminUser);

        // Create compound class for different company
        $otherCompany = 999;
        $compoundClass = CompoundClass::factory()->create([
            'ownercompany' => $otherCompany,
            'is_deleted' => false
        ]);

        $foundCompoundClass = $this->compoundClassService->getCompoundClassById($compoundClass->id);

        $this->assertNotNull($foundCompoundClass);
        $this->assertEquals($compoundClass->id, $foundCompoundClass->id);
    }

    public function test_restricted_user_cannot_update_compound_class_from_different_company()
    {
        // Create compound class for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $compoundClass = CompoundClass::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Updated Compound Class',
            'description' => 'Updated Description'
        ];

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Unauthorized access to update compound class from different company');

        $this->compoundClassService->updateCompoundClass($compoundClass, $data, $this->user);
    }

    public function test_restricted_user_cannot_delete_compound_class_from_different_company()
    {
        // Create compound class for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $compoundClass = CompoundClass::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'is_deleted' => false
        ]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Unauthorized access to delete compound class from different company');

        $this->compoundClassService->deleteCompoundClass($compoundClass, $this->user);
    }

    public function test_admin_user_can_update_compound_class_from_any_company()
    {
        // Create admin user
        $adminUser = User::factory()->create([
            'company_id' => 1,
            'role' => 4 // Admin role
        ]);

        // Create compound class for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $compoundClass = CompoundClass::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Updated Compound Class',
            'description' => 'Updated Description'
        ];

        // Temporarily authenticate as admin user
        Auth::login($adminUser);

        $updatedCompoundClass = $this->compoundClassService->updateCompoundClass($compoundClass, $data, $adminUser);

        $this->assertEquals('Updated Compound Class', $updatedCompoundClass->name);
        $this->assertEquals('Updated Description', $updatedCompoundClass->description);
    }

    public function test_admin_user_can_delete_compound_class_from_any_company()
    {
        // Create admin user
        $adminUser = User::factory()->create([
            'company_id' => 1,
            'role' => 4 // Admin role
        ]);

        // Create compound class for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $compoundClass = CompoundClass::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'is_deleted' => false
        ]);

        // Temporarily authenticate as admin user
        Auth::login($adminUser);

        $result = $this->compoundClassService->deleteCompoundClass($compoundClass, $adminUser);

        $this->assertTrue($result);
        $this->assertEquals(1, $compoundClass->fresh()->is_deleted);
    }
} 