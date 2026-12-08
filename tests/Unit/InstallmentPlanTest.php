<?php

namespace Tests\Unit;

use App\Domain\Exceptions\DomainException;
use App\Domain\Sales\InstallmentPlan;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class InstallmentPlanTest extends TestCase
{
    public function test_divides_evenly_and_puts_remainder_cents_in_first_installment(): void
    {
        $this->assertSame([1000, 1000, 1000], InstallmentPlan::split(3000, 3));
        $this->assertSame([3334, 3333, 3333], InstallmentPlan::split(10000, 3));
        $this->assertSame([1669, 1666, 1666, 1666, 1666, 1666], InstallmentPlan::split(9999, 6));
    }

    public function test_builds_schedule_with_30_day_intervals(): void
    {
        $firstDue = Carbon::parse('2026-06-10');
        $schedule = InstallmentPlan::buildSchedule(10000, 3, $firstDue);

        $this->assertCount(3, $schedule);
        $this->assertSame(1, $schedule[0]['number']);
        $this->assertSame(3334, $schedule[0]['amount_cents']);
        $this->assertSame('2026-06-10', $schedule[0]['due_date']);
        $this->assertSame('2026-07-10', $schedule[1]['due_date']);
        $this->assertSame(3333, $schedule[1]['amount_cents']);
        $this->assertSame('2026-08-09', $schedule[2]['due_date']);
    }

    public function test_rejects_invalid_installment_counts(): void
    {
        $this->expectException(DomainException::class);
        InstallmentPlan::split(10000, 13);
    }

    public function test_rejects_zero_installments(): void
    {
        $this->expectException(DomainException::class);
        InstallmentPlan::split(10000, 0);
    }
}
