<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\UpdateStrainRequest;
use App\Models\Specie;
use App\Models\Strain;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class UpdateStrainRequestTest extends TestCase
{
    use RefreshDatabase;

    protected UpdateStrainRequest $request;
    protected User $user;
    protected Specie $specie;
    protected Strain $strain;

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
        
        // Create test specie
        $this->specie = Specie::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);
        
        // Create test strain
        $this->strain = Strain::factory()->create([
            'name' => 'Original Strain',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);
        
        // Mock the route parameter
        $this->request = new UpdateStrainRequest();
        $this->request->setRouteResolver(function () {
            return new class($this->strain->id) {
                private $strainId;
                
                public function __construct($strainId) {
                    $this->strainId = $strainId;
                }
                
                public function parameter($param) {
                    return $param === 'strain' ? $this->strainId : null;
                }
            };
        });
    }

    public function test_validation_passes_with_valid_data()
    {
        $data = [
            'name' => 'Updated Strain',
            'specie_id' => $this->specie->id
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->passes());
    }

    public function test_validation_passes_without_specie_id()
    {
        $data = [
            'name' => 'Updated Strain'
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->passes());
    }

    public function test_validation_fails_without_name()
    {
        $data = [
            'specie_id' => $this->specie->id
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('name'));
    }

    public function test_validation_fails_with_empty_name()
    {
        $data = [
            'name' => '',
            'specie_id' => $this->specie->id
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('name'));
    }

    public function test_validation_fails_with_name_too_long()
    {
        $data = [
            'name' => str_repeat('a', 256), // 256 characters
            'specie_id' => $this->specie->id
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('name'));
    }

    public function test_validation_passes_with_same_name_for_same_strain()
    {
        $data = [
            'name' => 'Original Strain', // Same name as the strain being updated
            'specie_id' => $this->specie->id
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->passes());
    }

    public function test_validation_fails_with_duplicate_name_from_other_strain()
    {
        // Create another strain with different name
        $otherStrain = Strain::factory()->create([
            'name' => 'Other Strain',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false
        ]);

        $data = [
            'name' => 'Other Strain', // Try to use name from other strain
            'specie_id' => $this->specie->id
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('name'));
    }

    public function test_validation_passes_with_duplicate_name_from_deleted_strain()
    {
        // Create deleted strain with same name
        Strain::factory()->create([
            'name' => 'Deleted Strain',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => true
        ]);

        $data = [
            'name' => 'Deleted Strain',
            'specie_id' => $this->specie->id
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->passes());
    }

    public function test_validation_fails_with_invalid_specie_id()
    {
        $data = [
            'name' => 'Updated Strain',
            'specie_id' => 999 // Non-existent specie
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('specie_id'));
    }

    public function test_validation_fails_with_deleted_specie()
    {
        // Create deleted specie
        $deletedSpecie = Specie::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => true
        ]);

        $data = [
            'name' => 'Updated Strain',
            'specie_id' => $deletedSpecie->id
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('specie_id'));
    }

    public function test_validation_fails_with_non_integer_specie_id()
    {
        $data = [
            'name' => 'Updated Strain',
            'specie_id' => 'not-an-integer'
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('specie_id'));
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
        $this->assertStringContainsString('strain name', $errors->first('name'));
    }

    public function test_validation_passes_with_valid_specie_id()
    {
        $data = [
            'name' => 'Updated Strain',
            'specie_id' => $this->specie->id
        ];

        $validator = Validator::make($data, $this->request->rules());
        
        $this->assertTrue($validator->passes());
    }
} 