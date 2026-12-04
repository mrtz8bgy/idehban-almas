<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/*
| فاز ۸ — معیار پذیرش ۳: فهرست ۱۰هزار ردیفی < ۲ ثانیه (اندازه‌گیری ثبت‌شده در گزارش)
| درخت‌کاری حجمی: ۵۰۰ مشتری + ۱۰٬۰۰۰ سفارش + ۱۰٬۰۰۰ تراکنش مالی →
| پاسخ فهرست‌های سنگین (سفارش‌ها، دفتر کل با تجمیع) زیر ۲ ثانیه.
*/
class PerformanceTest extends TestCase
{
    use RefreshDatabase;

    protected function seedVolume(): void
    {
        $this->seed();
        DB::connection()->disableQueryLog();

        // مشتری‌ها — chunk ۱۰۰تایی بدون تجمع آرایه
        for ($i = 0; $i < 500; $i += 100) {
            $chunk = [];
            for ($j = $i; $j < $i + 100; $j++) {
                $chunk[] = [
                    'code' => sprintf('CUST-PERF-%04d', $j), 'type' => 'individual',
                    'display_name' => 'مشتری حجمی '.$j, 'mobile' => sprintf('093700%04d', $j % 10000),
                    'status' => 'active', 'owner_user_id' => 1,
                    'created_at' => now(), 'updated_at' => now(),
                ];
            }
            DB::table('customers')->insert($chunk);
        }
        $customerIds = DB::table('customers')->where('code', 'like', 'CUST-PERF-%')->pluck('id')->all();

        // سفارش‌ها — ۱۰هزار ردیف در chunk ۵۰۰تایی
        for ($i = 0; $i < 10000; $i += 500) {
            $chunk = [];
            for ($j = $i; $j < $i + 500; $j++) {
                $chunk[] = [
                    'code' => sprintf('ORD-PERF-%05d', $j),
                    'customer_id' => $customerIds[$j % count($customerIds)],
                    'source' => 'site', 'status' => 'paid',
                    'total_amount' => 400_000_000, 'discount_amount' => 0, 'final_amount' => 400_000_000,
                    'created_at' => now(), 'updated_at' => now(),
                ];
            }
            DB::table('orders')->insert($chunk);
        }

        // تراکنش‌های مالی — ۱۰هزار ردیف
        for ($i = 0; $i < 10000; $i += 500) {
            $chunk = [];
            for ($j = $i; $j < $i + 500; $j++) {
                $chunk[] = [
                    'type' => $j % 5 === 0 ? 'expense' : 'income',
                    'amount' => 1_000_000 + $j, 'occurred_at' => now(),
                    'title' => 'تراکنش حجمی '.$j,
                    'created_at' => now(), 'updated_at' => now(),
                ];
            }
            DB::table('financial_transactions')->insert($chunk);
        }
    }

    protected function measure(callable $fn): float
    {
        $start = microtime(true);
        $fn();
        $elapsed = microtime(true) - $start;

        return $elapsed;
    }

    public function test_orders_index_with_10k_rows_responds_under_two_seconds(): void
    {
        $this->seedVolume();
        $admin = User::where('mobile', '09120000000')->firstOrFail();

        $elapsed = $this->measure(function () use ($admin) {
            $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk();
        });
        $this->assertLessThan(2.0, $elapsed, "فهرست سفارش‌ها ۱۰هزار ردیفی {$elapsed}s طول کشید (> ۲s)");

        // جست‌وجو با ایندکس prefix
        $elapsedSearch = $this->measure(function () use ($admin) {
            $this->actingAs($admin)->get(route('admin.orders.index', ['q' => 'ORD-PERF-09999']))->assertOk();
        });
        $this->assertLessThan(2.0, $elapsedSearch, "جست‌وجوی فهرست سفارش‌ها {$elapsedSearch}s طول کشید (> ۲s)");

        fwrite(STDERR, sprintf("\n[PERF] orders index: %.3fs | search: %.3fs\n", $elapsed, $elapsedSearch));
    }

    public function test_ledger_page_with_10k_transactions_responds_under_two_seconds(): void
    {
        $this->seedVolume();
        $finance = User::where('mobile', '09120000008')->firstOrFail();

        $elapsed = $this->measure(function () use ($finance) {
            $this->actingAs($finance)->get(route('admin.finance.transactions.index'))->assertOk();
        });
        $this->assertLessThan(2.0, $elapsed, "دفتر کل ۱۰هزار ردیفی {$elapsed}s طول کشید (> ۲s)");

        // گزارش مالی — تجمیع کل بازه روی ۱۰هزار ردیف + نمودار ۱۲ماهه
        $elapsedReport = $this->measure(function () use ($finance) {
            $this->actingAs($finance)->get(route('admin.finance.reports'))->assertOk();
        });
        $this->assertLessThan(2.0, $elapsedReport, "گزارش مالی {$elapsedReport}s طول کشید (> ۲s)");

        fwrite(STDERR, sprintf("\n[PERF] ledger: %.3fs | report: %.3fs\n", $elapsed, $elapsedReport));
    }
}
