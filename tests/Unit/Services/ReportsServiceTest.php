<?php

namespace Tests\Unit\Services;

use App\Models\Reports;
use App\Models\User;
use App\Services\ReportsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ReportsServiceTest extends TestCase
{
    use RefreshDatabase;

    protected ReportsService $reportsService;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Disable foreign key constraints for SQLite testing
        if (config('database.default') === 'sqlite') {
            \DB::statement('PRAGMA foreign_keys = OFF');
        }
        
        $this->reportsService = new ReportsService();
        $this->user = User::factory()->create([
            'company_id' => 1,
        ]);

        Auth::login($this->user);
    }

    public function test_get_all_reports()
    {
        // Create test reports
        Reports::factory()->count(3)->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id
        ]);

        $result = $this->reportsService->getAllReports();

        $this->assertCount(3, $result);
        $this->assertEquals(3, $result->total());
    }

    public function test_get_report_by_id()
    {
        $report = Reports::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id
        ]);

        $result = $this->reportsService->getReportById($report->id);

        $this->assertNotNull($result);
        $this->assertEquals($report->id, $result->id);
    }

    public function test_get_report_by_id_not_found()
    {
        $result = $this->reportsService->getReportById(999);

        $this->assertNull($result);
    }

    public function test_create_report()
    {
        $data = [
            'study_id' => 1,
            'file' => 'test.pdf',
            'filepath' => '/storage/reports/test.pdf',
            'filesize' => 1.5
        ];

        $result = $this->reportsService->createReport($data, $this->user);

        $this->assertNotNull($result);
        $this->assertEquals($data['file'], $result->file);
        $this->assertEquals($data['filepath'], $result->filepath);
        $this->assertEquals($this->user->id, $result->createdby);
        $this->assertEquals($this->user->company_id, $result->ownercompany);
    }

    public function test_update_report()
    {
        $report = Reports::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id
        ]);

        $updateData = [
            'file' => 'updated.pdf',
            'filepath' => '/storage/reports/updated.pdf',
            'filesize' => 2.5
        ];

        $result = $this->reportsService->updateReport($report, $updateData, $this->user);

        $this->assertEquals($updateData['file'], $result->file);
        $this->assertEquals($updateData['filepath'], $result->filepath);
        $this->assertEquals($updateData['filesize'], $result->filesize);
        $this->assertEquals($this->user->id, $result->lastupdatedby);
    }

    public function test_delete_report()
    {
        $report = Reports::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id
        ]);

        $result = $this->reportsService->deleteReport($report, $this->user);

        $this->assertTrue($result);
        
        // Debug: Check the actual value
        $freshReport = $report->fresh();
        $this->assertEquals(1, $freshReport->is_deleted, "Expected is_deleted to be 1, but got: " . var_export($freshReport->is_deleted, true));
    }

    public function test_get_by_study_id()
    {
        $studyId = 1;
        Reports::factory()->count(2)->create([
            'study_id' => $studyId,
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id
        ]);

        $result = $this->reportsService->getByStudyId($studyId);

        $this->assertCount(2, $result);
        $this->assertEquals(2, $result->total());
    }

    public function test_filter_reports()
    {
        Reports::factory()->create([
            'study_id' => 1,
            'file' => 'test1.pdf',
            'filepath' => '/storage/reports/test1.pdf',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id
        ]);

        Reports::factory()->create([
            'study_id' => 2,
            'file' => 'test2.pdf',
            'filepath' => '/storage/reports/test2.pdf',
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id
        ]);

        $filters = ['study_id' => 1, 'file' => 'test1'];
        $result = $this->reportsService->filterReports($filters);

        $this->assertCount(1, $result);
        $this->assertEquals(1, $result->total());
    }

    public function test_exists()
    {
        $report = Reports::factory()->create([
            'ownercompany' => $this->user->company_id,
            'is_deleted' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id
        ]);

        $result = $this->reportsService->exists($report->id);

        $this->assertTrue($result);
    }

    public function test_exists_not_found()
    {
        $result = $this->reportsService->exists(999);

        $this->assertFalse($result);
    }

    public function test_get_by_company()
    {
        $companyId = 1;
        Reports::factory()->count(3)->create([
            'ownercompany' => $companyId,
            'is_deleted' => false,
            'createdby' => $this->user->id,
            'lastupdatedby' => $this->user->id
        ]);

        $result = $this->reportsService->getByCompany($companyId);

        $this->assertCount(3, $result);
    }

    public function test_admin_user_can_see_all_companies()
    {
        // Create admin user
        $adminUser = User::factory()->create([
            'company_id' => 2,
            'role' => 4
        ]);

        // Create reports for different companies
        Reports::factory()->create([
            'ownercompany' => 1,
            'is_deleted' => false,
            'createdby' => $adminUser->id,
            'lastupdatedby' => $adminUser->id
        ]);

        Reports::factory()->create([
            'ownercompany' => 2,
            'is_deleted' => false,
            'createdby' => $adminUser->id,
            'lastupdatedby' => $adminUser->id
        ]);

        Auth::login($adminUser);

        $result = $this->reportsService->getAllReports();

        // Admin should see all reports
        $this->assertCount(2, $result);
    }

    public function test_normal_user_can_only_see_own_company()
    {
        // Create normal user
        $normalUser = User::factory()->create([
            'company_id' => 1,
            'role' => 1
        ]);

        // Create reports for different companies
        Reports::factory()->create([
            'ownercompany' => 1,
            'is_deleted' => false,
            'createdby' => $normalUser->id,
            'lastupdatedby' => $normalUser->id
        ]);

        Reports::factory()->create([
            'ownercompany' => 2,
            'is_deleted' => false,
            'createdby' => $normalUser->id,
            'lastupdatedby' => $normalUser->id
        ]);

        Auth::login($normalUser);

        $result = $this->reportsService->getAllReports();

        // Normal user should only see reports from their company
        $this->assertCount(1, $result);
    }
} 