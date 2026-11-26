<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ComplexityLevel;
use App\Enums\PeriodType;
use App\Enums\PriorityLevel;
use App\Enums\ReviewDecision;
use App\Enums\TargetStatus;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Target;
use App\Models\Task;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkCategory;
use App\Models\WorkPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MedTechLogTest extends TestCase
{
    use RefreshDatabase;

    private Unit $unit;
    private WorkCategory $category;
    private WorkPeriod $period;
    private User $admin;
    private User $supervisor;
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->unit = Unit::create(['code' => 'IT', 'name' => 'IT & SIMRS', 'is_active' => true]);
        $this->category = WorkCategory::create(['code' => 'DEV', 'name' => 'Pengembangan', 'color' => '#0F766E', 'is_active' => true]);
        $this->period = WorkPeriod::create([
            'name' => 'November 2026',
            'type' => PeriodType::Monthly,
            'start_date' => now()->startOfMonth(),
            'end_date' => now()->endOfMonth(),
            'is_active' => true,
        ]);

        $this->admin = User::factory()->create([
            'role' => UserRole::Admin,
            'unit_id' => $this->unit->id,
            'is_active' => true,
        ]);

        $this->supervisor = User::factory()->create([
            'role' => UserRole::Supervisor,
            'unit_id' => $this->unit->id,
            'supervisor_id' => $this->admin->id,
            'is_active' => true,
        ]);

        $this->staff = User::factory()->create([
            'role' => UserRole::Staff,
            'unit_id' => $this->unit->id,
            'supervisor_id' => $this->supervisor->id,
            'is_active' => true,
        ]);
    }

    public function test_rbac_access_control_is_enforced(): void
    {
        // Staff cannot access admin master data, audit logs, or review queue
        $this->actingAs($this->staff)->get(route('dashboard'))->assertOk();
        $this->actingAs($this->staff)->get(route('master.users.index'))->assertForbidden();
        $this->actingAs($this->staff)->get(route('audit-logs.index'))->assertForbidden();
        $this->actingAs($this->staff)->get(route('reviews.index'))->assertForbidden();
        $this->actingAs($this->staff)->get(route('targets.create'))->assertForbidden();

        // Supervisor can access reviews & target creation, but not admin master data
        $this->actingAs($this->supervisor)->get(route('reviews.index'))->assertOk();
        $this->actingAs($this->supervisor)->get(route('targets.create'))->assertOk();
        $this->actingAs($this->supervisor)->get(route('master.users.index'))->assertForbidden();

        // Admin can access everything
        $this->actingAs($this->admin)->get(route('master.users.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('master.units.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('master.categories.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('master.periods.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('audit-logs.index'))->assertOk();
    }

    public function test_end_to_end_target_task_worklog_progress_and_review_workflow(): void
    {
        Storage::fake('public');

        // 1. Supervisor creates target
        $this->actingAs($this->supervisor)->post(route('targets.store'), [
            'title' => 'Integrasi Modul Lab',
            'description' => 'Integrasi LIS',
            'work_period_id' => $this->period->id,
            'unit_id' => $this->unit->id,
            'work_category_id' => $this->category->id,
            'owner_id' => $this->staff->id,
            'output_unit' => 'modul',
            'target_value' => 4,
            'weight' => 40,
            'priority' => PriorityLevel::High->value,
            'status' => TargetStatus::Active->value,
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->endOfMonth()->toDateString(),
        ])->assertRedirect();

        $target = Target::firstOrFail();
        $this->assertStringStartsWith('TGT-', $target->code);

        // 2. Staff creates task under target
        $this->actingAs($this->staff)->post(route('tasks.store'), [
            'title' => 'Buat API Hasil Lab',
            'target_id' => $target->id,
            'work_category_id' => $this->category->id,
            'assigned_to' => $this->staff->id,
            'estimated_hours' => 4,
            'estimated_start_date' => now()->toDateString(),
            'due_date' => now()->addDays(3)->toDateString(),
            'complexity' => ComplexityLevel::Medium->value,
            'estimated_output' => 2,
            'output_unit' => 'modul',
            'priority' => PriorityLevel::High->value,
        ])->assertRedirect();

        $task = Task::firstOrFail();
        $this->assertStringStartsWith('TSK-', $task->code);

        // 3. On Hold status requires obstacle and solution_plan
        $this->actingAs($this->staff)->post(route('work-logs.store'), [
            'task_id' => $task->id,
            'log_date' => now()->toDateString(),
            'duration_minutes' => 60,
            'output_achieved' => 0,
            'activity_description' => 'Menunggu akses API LIS',
            'status_after_log' => TaskStatus::OnHold->value,
        ])->assertSessionHasErrors(['obstacle', 'solution_plan']);

        // 4. Staff logs work with attachment -> auto-updates task & target
        $file = UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf');
        $this->actingAs($this->staff)->post(route('work-logs.store'), [
            'task_id' => $task->id,
            'log_date' => now()->toDateString(),
            'duration_minutes' => 180,
            'output_achieved' => 2,
            'activity_description' => 'Selesai membangun endpoint hasil lab dan pengujian.',
            'status_after_log' => TaskStatus::InProgress->value,
            'attachments' => [$file],
        ])->assertRedirect(route('tasks.show', $task));

        $task->refresh();
        $target->refresh();
        $this->assertEquals(3.0, (float) $task->actual_hours);
        $this->assertEquals(2.0, (float) $task->actual_output);
        $this->assertEquals(100, $task->progress_percent);
        $this->assertEquals(2.0, (float) $target->achieved_value);
        $this->assertEquals(50.0, $target->achievement_percent);

        // 5. Staff submits for review -> Supervisor notified
        $this->actingAs($this->staff)->post(route('tasks.submit-review', $task))->assertRedirect();
        $task->refresh();
        $this->assertEquals(TaskStatus::PendingReview, $task->status);
        $this->assertEquals(1, $this->supervisor->unreadNotifications()->count());

        // 6. Supervisor approves -> Task Completed & Staff notified
        $this->actingAs($this->supervisor)->post(route('reviews.store', $task), [
            'decision' => ReviewDecision::Approved->value,
            'comments' => 'Sesuai spesifikasi.',
        ])->assertRedirect(route('reviews.index'));

        $task->refresh();
        $this->assertEquals(TaskStatus::Completed, $task->status);
        $this->assertNotNull($task->actual_completed_at);
        $this->assertEquals(1, $this->staff->unreadNotifications()->count());
    }

    public function test_variance_reports_and_exports_work(): void
    {
        Task::create([
            'work_category_id' => $this->category->id,
            'assigned_to' => $this->staff->id,
            'created_by' => $this->supervisor->id,
            'title' => 'Pengujian Backup Server',
            'estimated_hours' => 5,
            'actual_hours' => 6,
            'estimated_start_date' => now()->subDays(2),
            'due_date' => now()->addDay(),
            'complexity' => ComplexityLevel::Medium,
            'estimated_output' => 1,
            'actual_output' => 1,
            'output_unit' => 'server',
            'progress_percent' => 100,
            'priority' => PriorityLevel::Medium,
            'status' => TaskStatus::Completed,
            'actual_completed_at' => now(),
        ]);

        $this->actingAs($this->admin)->get(route('variance.index'))
            ->assertOk()
            ->assertSee('Pengujian Backup Server');

        $this->actingAs($this->admin)->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Pengujian Backup Server');

        $pdfResponse = $this->actingAs($this->admin)->get(route('reports.export-pdf'));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));

        $excelResponse = $this->actingAs($this->admin)->get(route('reports.export-excel'));
        $excelResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excelResponse->headers->get('content-type')
        );

        $this->artisan('app:check-deadlines')->assertSuccessful();
    }
}
