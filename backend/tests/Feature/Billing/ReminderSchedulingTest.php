<?php

namespace Tests\Feature\Billing;

use App\Models\ReminderLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Billing\Concerns\CreatesBillingFixtures;
use Tests\TestCase;

class ReminderSchedulingTest extends TestCase
{
    use CreatesBillingFixtures;
    use RefreshDatabase;

    public function test_pre_due_reminder_command_logs_delivery(): void
    {
        $context = $this->createBillingContext();

        $context['invoice']->update([
            'status' => 'open',
            'due_at' => now()->addHours(8),
        ]);

        $this->artisan('billing:send-pre-due-reminders')->assertExitCode(0);

        $this->assertDatabaseHas('reminder_logs', [
            'invoice_id' => $context['invoice']->id,
            'type' => 'pre_due',
            'channel' => 'email',
        ]);

        $this->assertSame(1, ReminderLog::query()->count());
    }
}
