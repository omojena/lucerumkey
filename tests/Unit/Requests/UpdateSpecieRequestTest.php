<?php

namespace Tests\Unit\Requests;

use App\Models\Specie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class UpdateSpecieRequestTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Specie $specie;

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
        
        $this->specie = Specie::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);
        
        Auth::login($this->user);
    }

    public function test_authorization_passes_for_authorized_user()
    {
        $request = new \App\Http\Requests\UpdateSpecieRequest();
        
        $this->assertTrue($request->authorize());
    }

    public function test_authorization_fails_for_unauthorized_user()
    {
        $unauthorizedUser = User::factory()->create([
            'role' => 5 // Unauthorized role
        ]);
        
        Auth::login($unauthorizedUser);
        
        $request = new \App\Http\Requests\UpdateSpecieRequest();
        
        $this->assertFalse($request->authorize());
    }

    public function test_custom_error_messages()
    {
        $request = new \App\Http\Requests\UpdateSpecieRequest();
        $messages = $request->messages();

        $this->assertArrayHasKey('name.required', $messages);
        $this->assertArrayHasKey('name.unique', $messages);
        $this->assertArrayHasKey('description.required', $messages);
    }

    public function test_attributes()
    {
        $request = new \App\Http\Requests\UpdateSpecieRequest();
        $attributes = $request->attributes();

        $this->assertArrayHasKey('name', $attributes);
        $this->assertArrayHasKey('description', $attributes);
    }

    public function test_rules_are_defined()
    {
        $request = new \App\Http\Requests\UpdateSpecieRequest();
        $rules = $request->rules();

        $this->assertArrayHasKey('name', $rules);
        $this->assertArrayHasKey('description', $rules);
    }
} 