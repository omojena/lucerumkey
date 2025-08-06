<?php

namespace Tests\Unit\Services;

use App\Models\TargetClass;
use App\Models\User;
use App\Services\TargetClassService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class TargetClassServiceTest extends TestCase
{
    use RefreshDatabase;

    protected TargetClassService $targetClassService;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Disable foreign key constraints for SQLite testing
        if (config('database.default') === 'sqlite') {
            \DB::statement('PRAGMA foreign_keys = OFF');
        }
        
        $this->targetClassService = new TargetClassService();
        
        // Create a test user
        $this->user = User::factory()->create([
            'company_id' => 1
        ]);
        
        Auth::login($this->user);
    }

    public function test_can_create_target_class()
    {
        $data = [
            'name' => 'Test Target Class',
            'description' => 'Test Description'
        ];

        $targetClass = $this->targetClassService->createTargetClass($data, $this->user);

        $this->assertInstanceOf(TargetClass::class, $targetClass);
        $this->assertEquals('Test Target Class', $targetClass->name);
        $this->assertEquals('Test Description', $targetClass->description);
        $this->assertEquals($this->user->id, $targetClass->createdby);
        $this->assertEquals($this->user->company_id, $targetClass->ownercompany);
    }

    public function test_can_create_target_class_without_description()
    {
        $data = [
            'name' => 'Test Target Class'
        ];

        $targetClass = $this->targetClassService->createTargetClass($data, $this->user);

        $this->assertInstanceOf(TargetClass::class, $targetClass);
        $this->assertEquals('Test Target Class', $targetClass->name);
        $this->assertNull($targetClass->description);
    }

    public function test_can_get_target_class_by_id()
    {
        $targetClass = TargetClass::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $foundTargetClass = $this->targetClassService->getTargetClassById($targetClass->id);

        $this->assertInstanceOf(TargetClass::class, $foundTargetClass);
        $this->assertEquals($targetClass->id, $foundTargetClass->id);
    }

    public function test_returns_null_for_deleted_target_class()
    {
        $targetClass = TargetClass::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => true
        ]);

        $foundTargetClass = $this->targetClassService->getTargetClassById($targetClass->id);

        $this->assertNull($foundTargetClass);
    }

    public function test_can_update_target_class()
    {
        $targetClass = TargetClass::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Updated Target Class',
            'description' => 'Updated Description'
        ];

        $updatedTargetClass = $this->targetClassService->updateTargetClass($targetClass, $data, $this->user);

        $this->assertEquals('Updated Target Class', $updatedTargetClass->name);
        $this->assertEquals('Updated Description', $updatedTargetClass->description);
        $this->assertEquals($this->user->id, $updatedTargetClass->lastupdatedby);
    }

    public function test_can_delete_target_class()
    {
        $targetClass = TargetClass::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $result = $this->targetClassService->deleteTargetClass($targetClass, $this->user);

        $this->assertTrue($result);
        $this->assertEquals(1, $targetClass->fresh()->is_deleted);
        $this->assertEquals($this->user->id, $targetClass->fresh()->lastupdatedby);
    }

    public function test_can_get_all_target_classes()
    {
        // Create multiple target classes
        TargetClass::factory()->count(3)->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $targetClasses = $this->targetClassService->getAllTargetClasses(15);

        $this->assertEquals(3, $targetClasses->count());
    }

    public function test_name_exists_check()
    {
        $targetClass = TargetClass::factory()->create([
            'name' => 'Existing Target Class',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $exists = $this->targetClassService->nameExists('Existing Target Class');

        $this->assertTrue($exists);
    }

    public function test_name_exists_excludes_current_record()
    {
        $targetClass = TargetClass::factory()->create([
            'name' => 'Test Target Class',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $exists = $this->targetClassService->nameExists('Test Target Class', $targetClass->id);

        $this->assertFalse($exists);
    }

    public function test_name_exists_returns_false_for_deleted_target_class()
    {
        $targetClass = TargetClass::factory()->create([
            'name' => 'Deleted Target Class',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => true
        ]);

        $exists = $this->targetClassService->nameExists('Deleted Target Class');

        $this->assertFalse($exists);
    }

    public function test_can_get_target_classes_by_company()
    {
        // Create target classes for different companies
        TargetClass::factory()->count(2)->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        TargetClass::factory()->create([
            'ownercompany' => 999, // Different company
            'is_deleted' => false
        ]);

        $targetClasses = $this->targetClassService->getByCompany($this->user->company_id);

        $this->assertEquals(2, $targetClasses->count());
    }

    public function test_can_search_target_classes_by_name()
    {
        // Create target classes with specific names
        TargetClass::factory()->create([
            'name' => 'Kinase Target Class',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        TargetClass::factory()->create([
            'name' => 'Receptor Target Class',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        TargetClass::factory()->create([
            'name' => 'Other Class',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $targetClasses = $this->targetClassService->searchByName('Target Class', 15);

        $this->assertEquals(2, $targetClasses->count());
    }

    public function test_company_filter_applied_correctly()
    {
        // Create target class for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $targetClass = TargetClass::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'is_deleted' => false
        ]);

        $foundTargetClass = $this->targetClassService->getTargetClassById($targetClass->id);

        $this->assertNull($foundTargetClass);
    }

    public function test_admin_user_can_access_all_companies()
    {
        // Create admin user
        $adminUser = User::factory()->create([
            'company_id' => 1,
            'role' => 4 // Admin role
        ]);
        
        Auth::login($adminUser);

        // Create target class for different company
        $otherCompany = 999;
        $targetClass = TargetClass::factory()->create([
            'ownercompany' => $otherCompany,
            'is_deleted' => false
        ]);

        $foundTargetClass = $this->targetClassService->getTargetClassById($targetClass->id);

        $this->assertNotNull($foundTargetClass);
        $this->assertEquals($targetClass->id, $foundTargetClass->id);
    }

    public function test_restricted_user_cannot_update_target_class_from_different_company()
    {
        // Create target class for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $targetClass = TargetClass::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Updated Target Class',
            'description' => 'Updated Description'
        ];

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Unauthorized access to update target class from different company');

        $this->targetClassService->updateTargetClass($targetClass, $data, $this->user);
    }

    public function test_restricted_user_cannot_delete_target_class_from_different_company()
    {
        // Create target class for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $targetClass = TargetClass::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'is_deleted' => false
        ]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Unauthorized access to delete target class from different company');

        $this->targetClassService->deleteTargetClass($targetClass, $this->user);
    }

    public function test_admin_user_can_update_target_class_from_any_company()
    {
        // Create admin user
        $adminUser = User::factory()->create([
            'company_id' => 1,
            'role' => 4 // Admin role
        ]);

        // Create target class for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $targetClass = TargetClass::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Updated Target Class',
            'description' => 'Updated Description'
        ];

        // Temporarily authenticate as admin user
        Auth::login($adminUser);

        $updatedTargetClass = $this->targetClassService->updateTargetClass($targetClass, $data, $adminUser);

        $this->assertEquals('Updated Target Class', $updatedTargetClass->name);
        $this->assertEquals('Updated Description', $updatedTargetClass->description);
    }

    public function test_admin_user_can_delete_target_class_from_any_company()
    {
        // Create admin user
        $adminUser = User::factory()->create([
            'company_id' => 1,
            'role' => 4 // Admin role
        ]);

        // Create target class for different company
        $otherUser = User::factory()->create(['company_id' => 999]);
        $targetClass = TargetClass::factory()->create([
            'ownercompany' => $otherUser->company_id,
            'is_deleted' => false
        ]);

        // Temporarily authenticate as admin user
        Auth::login($adminUser);

        $result = $this->targetClassService->deleteTargetClass($targetClass, $adminUser);

        $this->assertTrue($result);
        $this->assertEquals(1, $targetClass->fresh()->is_deleted);
    }
} 