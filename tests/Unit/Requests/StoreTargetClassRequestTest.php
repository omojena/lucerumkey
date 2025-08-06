<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\StoreTargetClassRequest;
use App\Models\TargetClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreTargetClassRequestTest extends TestCase
{
    use RefreshDatabase;

    protected StoreTargetClassRequest $request;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Disable foreign key constraints for SQLite testing
        if (config('database.default') === 'sqlite') {
            \DB::statement('PRAGMA foreign_keys = OFF');
        }
        
        $this->request = new StoreTargetClassRequest();
        
        // Create test user
        $this->user = User::factory()->create([
            'company_id' => 1
        ]);
    }

    public function test_validation_passes_with_valid_data()
    {
        $data = [
            'name' => 'Test Target Class',
            'description' => 'Test Description'
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->passes());
    }

    public function test_validation_passes_without_description()
    {
        $data = [
            'name' => 'Test Target Class'
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->passes());
    }

    public function test_validation_fails_without_name()
    {
        $data = [
            'description' => 'Test Description'
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('name'));
    }

    public function test_validation_fails_with_empty_name()
    {
        $data = [
            'name' => '',
            'description' => 'Test Description'
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('name'));
    }

    public function test_validation_fails_with_name_too_long()
    {
        $data = [
            'name' => str_repeat('a', 256), // 256 characters
            'description' => 'Test Description'
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('name'));
    }

    public function test_validation_fails_with_duplicate_name()
    {
        // Create existing target class
        TargetClass::factory()->create([
            'name' => 'Existing Target Class',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Existing Target Class',
            'description' => 'Test Description'
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('name'));
    }

    public function test_validation_passes_with_duplicate_name_but_deleted_target_class()
    {
        // Create deleted target class with same name
        TargetClass::factory()->create([
            'name' => 'Deleted Target Class',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => true
        ]);

        $data = [
            'name' => 'Deleted Target Class',
            'description' => 'Test Description'
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->passes());
    }

    public function test_validation_fails_with_description_too_long()
    {
        $data = [
            'name' => 'Test Target Class',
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