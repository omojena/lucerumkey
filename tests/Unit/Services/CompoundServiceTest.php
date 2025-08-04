<?php

namespace Tests\Unit\Services;

use App\Models\Compound;
use App\Models\User;
use App\Services\CompoundService;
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
        Compound::factory()->create([
            'name' => 'Searchable Compound',
            'description' => 'This is searchable',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $results = $this->compoundService->searchCompounds('Searchable');

        $this->assertEquals(1, $results->total());
        $this->assertEquals('Searchable Compound', $results->first()->name);
    }
} 