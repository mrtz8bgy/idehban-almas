<?php

namespace Tests\Feature;

use App\Models\Reminder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Notification::fake();
    }

    protected function user(): User
    {
        return User::where('mobile', '09120000002')->firstOrFail();
    }

    public function test_user_can_create_and_complete_reminder(): void
    {
        $user = $this->user();
        $this->actingAs($user);

        $this->post(route('admin.reminders.store'), [
            'title'  => 'تماس با سرنخ مهم',
            'due_at' => now()->addHour()->format('Y-m-d\TH:i'),
        ])->assertRedirect();

        $reminder = Reminder::where('title', 'تماس با سرنخ مهم')->firstOrFail();
        $this->assertEquals('pending', $reminder->status->value);
        $this->assertEquals($user->id, $reminder->user_id);

        $this->post(route('admin.reminders.done', $reminder))->assertRedirect();
        $this->assertEquals('done', $reminder->fresh()->status->value);
        $this->assertNotNull($reminder->fresh()->done_at);
    }

    public function test_reminder_of_other_user_cannot_be_modified(): void
    {
        $owner = $this->user();
        $reminder = Reminder::create([
            'user_id' => $owner->id,
            'title'   => 'یادآور دیگران',
            'due_at'  => now()->addHour(),
        ]);

        // مدیر فروش دارای مجوز crm.* است ولی صاحب یادآور نیست → باید مسدود شود
        $other = User::where('mobile', '09120000001')->firstOrFail();
        $this->actingAs($other);

        $this->post(route('admin.reminders.done', $reminder))->assertSessionHasErrors();
        $this->assertEquals('pending', $reminder->fresh()->status->value);
    }

    public function test_scheduler_sends_notification_for_due_reminders(): void
    {
        Notification::fake();
        $user = $this->user();
        $reminder = Reminder::create([
            'user_id' => $user->id,
            'title'   => 'یادآور سررسید',
            'due_at'  => now()->subHour(),
        ]);

        $this->artisan('crm:send-reminder-notifications')->assertExitCode(0);

        Notification::assertSentTo($user, \App\Notifications\ReminderDueNotification::class);
        $this->assertNotNull($reminder->fresh()->notified_at, 'برای جلوگیری از اعلان تکراری باید notified_at ثبت شود.');

        // اجرای مجدد → اعلان تکراری نمی‌دهد
        Notification::fake();
        $this->artisan('crm:send-reminder-notifications');
        Notification::assertNothingSentTo($user);
    }

    public function test_past_due_date_is_rejected_on_create(): void
    {
        $this->actingAs($this->user());
        $this->post(route('admin.reminders.store'), [
            'title'  => 'یادآور گذشته',
            'due_at' => now()->subDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('due_at');
    }
}
