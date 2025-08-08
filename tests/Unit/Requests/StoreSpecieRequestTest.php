<?php

namespace Tests\Unit\Requests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class StoreSpecieRequestTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Disable foreign key constraints for SQLite testing
        if (config('database.default') === 'sqlite') {
            \DB::statement('PRAGMA foreign_keys = OFF');
        }
        
        $this->user = User::factory()->create([
            'company_id' => 1,
            'role' => 2
        ]);
        
        Auth::login($this->user);
    }

    public function test_validation_passes_with_valid_data()
    {
        $data = [
            'name' => 'Test Specie',
            'description' => 'Test Description'
        ];

        $request = new \App\Http\Requests\StoreSpecieRequest();
        $request->merge($data);

        $validator = validator($data, $request->rules());
        $this->assertTrue($validator->passes());
    }

    public function test_validation_fails_without_name()
    {
        $data = [
            'description' => 'Test Description'
        ];

        $request = new \App\Http\Requests\StoreSpecieRequest();
        $request->merge($data);

        $validator = validator($data, $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('name'));
    }

    public function test_validation_fails_with_empty_name()
    {
        $data = [
            'name' => '',
            'description' => 'Test Description'
        ];

        $request = new \App\Http\Requests\StoreSpecieRequest();
        $request->merge($data);

        $validator = validator($data, $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('name'));
    }

    public function test_validation_fails_with_short_name()
    {
        $data = [
            'name' => 'Te',
            'description' => 'Test Description'
        ];

        $request = new \App\Http\Requests\StoreSpecieRequest();
        $request->merge($data);

        $validator = validator($data, $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('name'));
    }

    public function test_validation_fails_with_long_name()
    {
        $data = [
            'name' => str_repeat('a', 256),
            'description' => 'Test Description'
        ];

        $request = new \App\Http\Requests\StoreSpecieRequest();
        $request->merge($data);

        $validator = validator($data, $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('name'));
    }

    public function test_validation_fails_without_description()
    {
        $data = [
            'name' => 'Test Specie'
        ];

        $request = new \App\Http\Requests\StoreSpecieRequest();
        $request->merge($data);

        $validator = validator($data, $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('description'));
    }

    public function test_validation_fails_with_empty_description()
    {
        $data = [
            'name' => 'Test Specie',
            'description' => ''
        ];

        $request = new \App\Http\Requests\StoreSpecieRequest();
        $request->merge($data);

        $validator = validator($data, $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('description'));
    }

    public function test_validation_fails_with_short_description()
    {
        $data = [
            'name' => 'Test Specie',
            'description' => 'Te'
        ];

        $request = new \App\Http\Requests\StoreSpecieRequest();
        $request->merge($data);

        $validator = validator($data, $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('description'));
    }

    public function test_validation_fails_with_long_description()
    {
        $data = [
            'name' => 'Test Specie',
            'description' => str_repeat('a', 256)
        ];

        $request = new \App\Http\Requests\StoreSpecieRequest();
        $request->merge($data);

        $validator = validator($data, $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('description'));
    }

    public function test_authorization_passes_for_authorized_user()
    {
        $request = new \App\Http\Requests\StoreSpecieRequest();
        
        $this->assertTrue($request->authorize());
    }

    public function test_authorization_fails_for_unauthorized_user()
    {
        $unauthorizedUser = User::factory()->create([
            'role' => 5 // Unauthorized role
        ]);
        
        Auth::login($unauthorizedUser);
        
        $request = new \App\Http\Requests\StoreSpecieRequest();
        
        $this->assertFalse($request->authorize());
    }

    public function test_custom_error_messages()
    {
        $request = new \App\Http\Requests\StoreSpecieRequest();
        $messages = $request->messages();

        $this->assertArrayHasKey('name.required', $messages);
        $this->assertArrayHasKey('name.unique', $messages);
        $this->assertArrayHasKey('description.required', $messages);
    }

    public function test_attributes()
    {
        $request = new \App\Http\Requests\StoreSpecieRequest();
        $attributes = $request->attributes();

        $this->assertArrayHasKey('name', $attributes);
        $this->assertArrayHasKey('description', $attributes);
    }
} 