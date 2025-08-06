<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\UpdateTargetClassRequest;
use App\Models\TargetClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class UpdateTargetClassRequestTest extends TestCase
{
    use RefreshDatabase;

    protected UpdateTargetClassRequest $request;
    protected User $user;
    protected TargetClass $targetClass;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Disable foreign key constraints for SQLite testing
        if (config('database.default') === 'sqlite') {
            \DB::statement('PRAGMA foreign_keys = OFF');
        }
        
        // Create test user
        $this->user = User::factory()->create([
            'company_id' => 1
        ]);
        
        // Create test target class
        $this->targetClass = TargetClass::factory()->create([
            'name' => 'Original Target Class',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);
        
        // Mock the route parameter
        $this->request = new UpdateTargetClassRequest();
        $this->request->setRouteResolver(function () {
            return new class($this->targetClass->id) {
                private $targetClassId;
                
                public function __construct($targetClassId) {
                    $this->targetClassId = $targetClassId;
                }
                
                public function parameter($param) {
                    return $param === 'targetclass' ? $this->targetClassId : null;
                }
            };
        });
    }

    public function test_validation_passes_with_valid_data()
    {
        $data = [
            'name' => 'Updated Target Class',
            'description' => 'Updated Description'
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->passes());
    }

    public function test_validation_passes_without_description()
    {
        $data = [
            'name' => 'Updated Target Class'
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->passes());
    }

    public function test_validation_fails_without_name()
    {
        $data = [
            'description' => 'Updated Description'
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('name'));
    }

    public function test_validation_fails_with_empty_name()
    {
        $data = [
            'name' => '',
            'description' => 'Updated Description'
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('name'));
    }

    public function test_validation_fails_with_name_too_long()
    {
        $data = [
            'name' => str_repeat('a', 256), // 256 characters
            'description' => 'Updated Description'
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('name'));
    }

    public function test_validation_passes_with_same_name_for_same_target_class()
    {
        $data = [
            'name' => 'Original Target Class', // Same name as the target class being updated
            'description' => 'Updated Description'
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->passes());
    }

    public function test_validation_fails_with_duplicate_name_from_other_target_class()
    {
        // Create another target class with different name
        $otherTargetClass = TargetClass::factory()->create([
            'name' => 'Other Target Class',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Other Target Class', // Try to use name from other target class
            'description' => 'Updated Description'
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('name'));
    }

    public function test_validation_passes_with_duplicate_name_from_deleted_target_class()
    {
        // Create deleted target class with same name
        TargetClass::factory()->create([
            'name' => 'Deleted Target Class',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => true
        ]);

        $data = [
            'name' => 'Deleted Target Class',
            'description' => 'Updated Description'
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->passes());
    }

    public function test_validation_fails_with_description_too_long()
    {
        $data = [
            'name' => 'Updated Target Class',
            'description' => str_repeat('a', 1001) // 1001 characters
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('description'));
    }

    public function test_custom_error_messages()
    {
        $data = [];

        $validator = Validator::make($data, $this->request->rules(), $this->request->messages());
        
        $this->assertTrue($validator->fails());
        
        $errors = $validator->errors();
        $this->assertStringContainsString('required', $errors->first('name'));
    }

    public function test_custom_attributes()
    {
        $data = [];

        $validator = Validator::make($data, $this->request->rules(), $this->request->messages(), $this->request->attributes());
        
        $this->assertTrue($validator->fails());
        
        $errors = $validator->errors();
        $this->assertStringContainsString('target class name', $errors->first('name'));
    }
} 