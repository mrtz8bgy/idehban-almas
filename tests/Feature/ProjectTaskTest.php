<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Customer;
use App\Models\Project;
use App\Models\Requirement;
use App\Models\Role;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use App\Services\Project\ProjectService;
use App\Services\Project\TaskService;
use App\Services\Sales\ContractService;
use App\Services\Sales\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTaskTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $tech;        // مدیر فنی
    protected User $devA;        // توسعه‌دهنده اول
    protected User $devB;        // توسعه‌دهنده دوم
    protected User $customerUser;
    protected Customer $customer;
    protected Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('mobile', '09120000000')->firstOrFail();
        $this->tech  = User::where('mobile', '09120000007')->firstOrFail();

        // توسعه‌دهنده‌ها — نقش developer (task.task.view/edit، بدون view_all)
        $devRole = Role::where('name', 'developer')->firstOrFail();
        $this->devA = User::firstOrCreate(['mobile' => '09120000098'], [
            'fullname' => 'توسعه‌دهنده الف', 'password' => 'User@1405', 'status' => 'active', 'joined_at' => now(),
        ]);
        $this->devB = User::firstOrCreate(['mobile' => '09120000097'], [
            'fullname' => 'توسعه‌دهنده ب', 'password' => 'User@1405', 'status' => 'active', 'joined_at' => now(),
        ]);
        $this->devA->roles()->syncWithoutDetaching([$devRole->id]);
        $this->devB->roles()->syncWithoutDetaching([$devRole->id]);

        // مشتری متصل به پنل
        $this->customerUser = User::where('mobile', '09120000010')->firstOrFail();
        $this->customer = Customer::firstOrCreate(['mobile' => '09351110010'], [
            'code' => 'CUST-1405-0100', 'type' => 'individual', 'display_name' => 'مشتری پروژه',
            'status' => 'active', 'owner_user_id' => 1,
        ]);
        $this->customer->forceFill(['user_id' => $this->customerUser->id])->save();

        $this->project = app(ProjectService::class)->create([
            'title' => 'راه‌اندازی فروشگاه', 'customer_id' => $this->customer->id,
            'manager_id' => $this->tech->id,
        ], $this->admin);
    }

    /** ساخت قرارداد فعال روی سفارش مشتری */
    protected function activeContract(): \App\Models\Contract
    {
        $order = app(OrderService::class)->createFromPublicSite([
            'full_name' => $this->customer->display_name, 'mobile' => $this->customer->mobile,
        ], \App\Models\Product::where('slug', 'wordpress-shop')->firstOrFail(), 1);

        // پرداخت کامل → قرارداد
        $payment = app(\App\Services\Sales\PaymentService::class)->register([
            'order_id' => $order->id, 'amount' => 400_000_000, 'method' => 'bank_transfer',
        ], $this->admin);
        app(\App\Services\Sales\PaymentService::class)->confirm($payment, User::where('mobile', '09120000008')->first());

        $contract = app(ContractService::class)->createFromOrder($order->fresh(), [], $this->admin);
        app(ContractService::class)->sign($contract, $this->admin);

        return $contract->fresh();
    }

    /* ==================== ایجاد و گردش پروژه ==================== */

    public function test_project_created_from_active_contract_links_customer(): void
    {
        $contract = $this->activeContract();

        $project = app(ProjectService::class)->create([
            'title' => 'از قرارداد', 'contract_id' => $contract->id, 'manager_id' => $this->tech->id,
        ], $this->admin);

        $this->assertEquals($contract->id, $project->contract_id);
        $this->assertEquals($this->customer->id, $project->customer_id);
        $this->assertEquals('planning', $project->status->value);
        $this->assertMatchesRegularExpression('/^PRJ-\d{4}-\d{4}$/', $project->code);
        $this->assertTrue($project->members->contains($this->tech->id)); // مدیر عضو شده
    }

    public function test_project_from_inactive_contract_is_rejected(): void
    {
        $contract = $this->activeContract();
        app(\App\Services\Sales\ContractService::class)->terminate($contract, 'فسخ آزمایشی', $this->admin);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(ProjectService::class)->create([
            'title' => 'از قرارداد فسخ‌شده', 'contract_id' => $contract->id,
        ], $this->admin);
    }

    public function test_invalid_project_transition_is_blocked(): void
    {
        // planning → delivered مستقیم مجاز نیست
        $this->actingAs($this->tech)
            ->post(route('admin.projects.status', $this->project), ['status' => 'delivered'])
            ->assertSessionHasErrors('status');
        $this->assertEquals('planning', $this->project->fresh()->status->value);

        // planning → in_progress → qa → (تحویل نیازمند مجوز و وظایف)
        $this->actingAs($this->tech)->post(route('admin.projects.status', $this->project), ['status' => 'in_progress']);
        $this->actingAs($this->tech)->post(route('admin.projects.status', $this->project), ['status' => 'qa']);
        $this->assertEquals('qa', $this->project->fresh()->status->value);

        // developer مجوز deliver ندارد
        $this->actingAs($this->devA)
            ->post(route('admin.projects.status', $this->project), ['status' => 'delivered'])
            ->assertForbidden();
    }

    public function test_delivery_blocked_until_all_tasks_done(): void
    {
        app(TaskService::class)->create([
            'project_id' => $this->project->id, 'title' => 'نصب قالب', 'assignee_id' => $this->devA->id,
        ], $this->tech);

        $this->actingAs($this->tech)->post(route('admin.projects.status', $this->project), ['status' => 'in_progress']);
        $this->actingAs($this->tech)->post(route('admin.projects.status', $this->project), ['status' => 'qa']);

        // وظیفه انجام‌نشده → تحویل رد می‌شود
        $this->actingAs($this->tech)
            ->post(route('admin.projects.status', $this->project), ['status' => 'delivered'])
            ->assertSessionHasErrors('status');
        $this->assertEquals('qa', $this->project->fresh()->status->value);
    }

    /* ==================== پیشرفت وزنی ==================== */

    public function test_weighted_progress_numeric(): void
    {
        $svc = app(TaskService::class);
        // داده مرجع: وظیفه ۵۰٪ با وزن ۸ ساعت + وظیفه ۱۰۰٪ با وزن ۲ ساعت → (۵۰×۸ + ۱۰۰×۲)/۱۰ = ۶۰٪
        $t1 = $svc->create(['project_id' => $this->project->id, 'title' => 'طراحی', 'assignee_id' => $this->devA->id, 'estimate_hours' => 8], $this->tech);
        $t2 = $svc->create(['project_id' => $this->project->id, 'title' => 'پیاده‌سازی', 'assignee_id' => $this->devB->id, 'estimate_hours' => 2], $this->tech);

        $svc->updateProgress($t1, 50, $this->devA);
        $this->assertEquals(50, $t1->fresh()->progress);
        $this->assertEquals(40, $this->project->fresh()->progress_percent); // (۵۰×۸ + ۰×۲) ÷ ۱۰ = ۴۰

        $svc->changeStatus($t2, TaskStatus::InProgress, $this->devB);
        $svc->changeStatus($t2, TaskStatus::Review, $this->devB);
        $svc->approve($t2, $this->tech); // done → progress ۱۰۰
        $this->assertEquals(100, $t2->fresh()->progress);

        $this->assertEquals(60, $this->project->fresh()->progress_percent); // معیار پذیرش ۳ — عددی
    }

    public function test_blocked_task_without_reason_is_rejected(): void
    {
        $task = app(TaskService::class)->create([
            'project_id' => $this->project->id, 'title' => 'اتصال درگاه', 'assignee_id' => $this->devA->id,
        ], $this->tech);

        app(TaskService::class)->changeStatus($task, TaskStatus::InProgress, $this->devA);

        // بدون شرح مانع — رد اعتبارسنجی (معیار پذیرش ۴)
        $this->actingAs($this->devA)
            ->post(route('admin.tasks.status', $task), ['status' => 'blocked', 'note' => ''])
            ->assertSessionHasErrors('status');
        $this->assertEquals('in_progress', $task->fresh()->status->value);

        // با شرح مانع — مجاز
        $this->actingAs($this->devA)
            ->post(route('admin.tasks.status', $task), ['status' => 'blocked', 'note' => 'دسترسی API درگاه داده نشده'])
            ->assertRedirect();
        $this->assertEquals('blocked', $task->fresh()->status->value);
        $this->assertEquals('دسترسی API درگاه داده نشده', $task->fresh()->blocked_reason);
    }

    /* ==================== مجری و افقی ==================== */

    public function test_developer_edits_only_own_tasks(): void
    {
        $own = app(TaskService::class)->create(['project_id' => $this->project->id, 'title' => 'وظیفه الف', 'assignee_id' => $this->devA->id], $this->tech);
        $other = app(TaskService::class)->create(['project_id' => $this->project->id, 'title' => 'وظیفه ب', 'assignee_id' => $this->devB->id], $this->tech);

        // مجری فقط وظایف خودش را می‌بیند (معیار پذیرش ۲ — افقی)
        $this->actingAs($this->devA)
            ->get(route('admin.tasks.index'))
            ->assertOk()
            ->assertSee($own->title)
            ->assertDontSee($other->title);

        // ویرایش وظیفه دیگری — ۴۰۳
        $this->actingAs($this->devA)
            ->post(route('admin.tasks.status', $other), ['status' => 'in_progress'])
            ->assertForbidden();

        // ویرایش وظیفه خود — مجاز
        $this->actingAs($this->devA)
            ->post(route('admin.tasks.status', $own), ['status' => 'in_progress'])
            ->assertRedirect();
    }

    /* ==================== تأیید وظیفه ==================== */

    public function test_approval_flow_review_needs_manager_approve(): void
    {
        $task = app(TaskService::class)->create([
            'project_id' => $this->project->id, 'title' => 'ماژول گزارش', 'assignee_id' => $this->devA->id,
        ], $this->tech);
        app(TaskService::class)->changeStatus($task, TaskStatus::InProgress, $this->devA);

        // درخواست تأیید مجری → review + needs_approval
        $this->actingAs($this->devA)
            ->post(route('admin.tasks.requestApproval', $task), ['note' => 'پیاده‌سازی کامل شد'])
            ->assertRedirect();
        $task->refresh();
        $this->assertEquals('review', $task->status->value);
        $this->assertTrue($task->needs_approval);

        // مجری نمی‌تواند خودش تأیید کند
        $this->actingAs($this->devA)
            ->post(route('admin.tasks.approve', $task))
            ->assertForbidden();

        // مدیر فنی تأیید → done + approved_by
        $this->actingAs($this->tech)
            ->post(route('admin.tasks.approve', $task))
            ->assertRedirect();
        $task->refresh();
        $this->assertEquals('done', $task->status->value);
        $this->assertEquals($this->tech->id, $task->approved_by);
        $this->assertEquals(100, $task->progress);
    }

    /* ==================== تحویل و تأیید مشتری ==================== */

    public function test_delivery_then_customer_approval_closes_project(): void
    {
        // وظیفه انجام‌شده
        $task = app(TaskService::class)->create(['project_id' => $this->project->id, 'title' => 'تنها وظیفه'], $this->tech);
        app(TaskService::class)->changeStatus($task, TaskStatus::InProgress, $this->devA);
        app(TaskService::class)->changeStatus($task, TaskStatus::Review, $this->devA);
        app(TaskService::class)->approve($task, $this->tech);

        $this->actingAs($this->tech)->post(route('admin.projects.status', $this->project), ['status' => 'in_progress']);
        $this->actingAs($this->tech)->post(route('admin.projects.status', $this->project), ['status' => 'qa']);
        $this->actingAs($this->tech)->post(route('admin.projects.status', $this->project), ['status' => 'delivered']);

        $project = $this->project->fresh();
        $this->assertEquals('delivered', $project->status->value);
        $this->assertNotNull($project->delivered_at);

        // مشتری دیگر نمی‌تواند تأیید کند (افقی)
        $otherUser = User::firstOrCreate(['mobile' => '09120000096'], [
            'fullname' => 'مشتری دیگر', 'password' => 'User@1405', 'status' => 'active', 'joined_at' => now(),
        ]);
        $otherCustomer = Customer::firstOrCreate(['mobile' => '09361110996'], [
            'code' => 'CUST-1405-0096', 'display_name' => 'دیگر', 'status' => 'active', 'owner_user_id' => 1,
        ]);
        $otherCustomer->forceFill(['user_id' => $otherUser->id])->save();
        $this->actingAs($otherUser)
            ->post(route('portal.projects.approveDelivery', $project))
            ->assertForbidden();

        // مشتری صاحب پروژه از پنل تأیید → closed + customer_approved_at (معیار پذیرش ۵)
        $this->actingAs($this->customerUser)
            ->post(route('portal.projects.approveDelivery', $project))
            ->assertRedirect();

        $project->refresh();
        $this->assertEquals('closed', $project->status->value);
        $this->assertNotNull($project->customer_approved_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'project.customer_approved']);

        // دیدن پروژه در پنل مشتری
        $this->actingAs($this->customerUser)
            ->get(route('portal.projects.show', $project))
            ->assertOk()
            ->assertSee($project->code);
    }

    public function test_customer_horizontal_blocked_on_project(): void
    {
        $otherUser = User::firstOrCreate(['mobile' => '09120000095'], [
            'fullname' => 'مشتری بی‌پروژه', 'password' => 'User@1405', 'status' => 'active', 'joined_at' => now(),
        ]);
        $otherCustomer = Customer::firstOrCreate(['mobile' => '09361110995'], [
            'code' => 'CUST-1405-0095', 'display_name' => 'بی‌پروژه', 'status' => 'active', 'owner_user_id' => 1,
        ]);
        $otherCustomer->forceFill(['user_id' => $otherUser->id])->save();

        $this->actingAs($otherUser)
            ->get(route('portal.projects.show', $this->project))
            ->assertForbidden();
    }

    /* ==================== اتصال نیازمندی ==================== */

    public function test_requirement_attachment_same_customer_only(): void
    {
        $svc = app(\App\Services\Support\RequirementService::class);
        $req = $svc->create(['title' => 'نیازمندی پروژه', 'description' => 'متن'], $this->customerUser, 'panel');

        // نیازمندی مشتری دیگر — رد
        $otherReq = $svc->create([
            'title' => 'نیازمندی دیگران', 'description' => 'متن',
        ], User::where('mobile', '09120000006')->first(), 'admin', ); // بدون customer مشخص؟ باید customer_id پاس شود
        \App\Models\Requirement::where('id', $otherReq->id)->update(['customer_id' => null, 'customer_id' => null]);
        $otherReq2 = \App\Models\Requirement::create([
            'code' => \App\Models\Requirement::nextCode(), 'customer_id' => null,
            'title' => 'بدون مشتری', 'description' => 'متن', 'status' => 'submitted', 'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->tech)
            ->post(route('admin.projects.requirements.attach', $this->project), ['requirement_id' => $otherReq2->id])
            ->assertSessionHasErrors('requirement_id');

        // نیازمندی همان مشتری — مجاز
        $this->actingAs($this->tech)
            ->post(route('admin.projects.requirements.attach', $this->project), ['requirement_id' => $req->id])
            ->assertRedirect();
        $this->assertEquals($this->project->id, $req->fresh()->project_id);
    }

    /* ==================== گزارش کار و پیوست ==================== */

    public function test_task_comment_with_attachment_and_horizontal_download(): void
    {
        $task = app(TaskService::class)->create([
            'project_id' => $this->project->id, 'title' => 'پیوست', 'assignee_id' => $this->devA->id,
        ], $this->tech);

        $this->actingAs($this->devA)
            ->post(route('admin.tasks.comments.store', $task), [
                'body' => 'فایل تست ضمیمه شد',
                'attachment' => \Illuminate\Http\Testing\File::fake()->create('build.zip', 10),
            ])
            ->assertRedirect();

        $comment = TaskComment::where('task_id', $task->id)->whereNotNull('attachment_path')->firstOrFail();

        $this->actingAs($this->devA)
            ->get(route('admin.tasks.attachment', [$task, $comment->id]))
            ->assertOk();

        // توسعه‌دهنده ب — عضو پروژه نیست و وظیفه‌اش نیست → ۴۰۳
        $this->actingAs($this->devB)
            ->get(route('admin.tasks.attachment', [$task, $comment->id]))
            ->assertForbidden();
    }
}
