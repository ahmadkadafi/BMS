<?php

namespace Tests\Feature;

use App\Services\DataRetentionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DataRetentionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Masa simpan dikunci agar test tidak bergantung pada .env; hari ke-100 sebelumnya adalah 2026-02-09
        config(['retention.monitoring_days' => 100]);
        Carbon::setTestNow(Carbon::create(2026, 5, 20, 1, 30, 0, config('app.timezone')));

        DB::table('daop')->insert(['id' => 1, 'nama' => 'Test', 'wilayah' => 'Test']);
        DB::table('resor')->insert(['id' => 1, 'nama' => 'Resor', 'alamat' => 'Test', 'n_asset' => 1, 'daop_id' => 1]);
        DB::table('gardu')->insert(['id' => 1, 'kode' => 'A', 'nama' => 'Gardu A', 'n_bank' => 1, 'n_batt' => 1, 'address' => 'Test', 'latitude' => 0, 'longitude' => 0, 'resor_id' => 1]);
        $device = ['id' => 1, 'serial_no' => 'X', 'merk' => 'Test', 'kapasitas' => 100, 'pemasangan' => '2026-01-01', 'status' => 'active', 'gardu_id' => 1];
        DB::table('battery')->insert($device);
        DB::table('charger')->insert($device);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function reading(string $at, float $temp = 25): void
    {
        DB::table('battery_monitoring')->insert([
            'measured_at' => $at, 'volt' => 13.6, 'thd' => 4, 'temp' => $temp, 'soc' => 100, 'soh' => 90, 'battery_id' => 1,
        ]);
        DB::table('charger_monitoring')->insert([
            'measured_at' => $at, 'voltage' => 122.5, 'current' => 1.5, 'charger_id' => 1,
        ]);
    }

    public function test_deletes_day_100_and_older_only(): void
    {
        $this->reading('2026-01-15 08:00:00');
        $this->reading('2026-02-09 23:59:59');
        $this->reading('2026-02-10 00:00:00');
        $this->reading('2026-05-19 08:00:00');

        $this->artisan('data:purge')->assertSuccessful();

        foreach (DataRetentionService::TABLES as $table) {
            $this->assertSame(
                ['2026-02-10 00:00:00', '2026-05-19 08:00:00'],
                DB::table($table)->orderBy('measured_at')->pluck('measured_at')->all()
            );
        }
    }

    public function test_daily_summaries_are_saved_before_deletion(): void
    {
        $this->reading('2026-02-01 08:00:00', 20);
        $this->reading('2026-02-01 09:00:00', 30);
        $this->reading('2026-05-19 08:00:00');

        $this->artisan('data:purge')->assertSuccessful();

        $stats = DB::table('monitoring_daily_stats')->whereDate('date', '2026-02-01')->first();
        $this->assertEquals(20, $stats->temp_min);
        $this->assertEquals(30, $stats->temp_max);
        $this->assertEquals(122.5, $stats->voltage_charge_max);
        $this->assertEquals(25, DB::table('battery_daily')->whereDate('date', '2026-02-01')->value('temp'));
    }

    public function test_existing_summary_is_not_overwritten_by_leftover_rows(): void
    {
        DB::table('monitoring_daily_stats')->insert(['gardu_id' => 1, 'date' => '2026-02-01', 'temp_min' => 10, 'temp_max' => 50]);
        $this->reading('2026-02-01 08:00:00', 20);

        $this->artisan('data:purge')->assertSuccessful();

        $this->assertEquals(50, DB::table('monitoring_daily_stats')->value('temp_max'));
        $this->assertSame(0, DB::table('battery_monitoring')->count());
    }

    public function test_deletes_across_multiple_batches(): void
    {
        foreach (range(1, 5) as $hour) {
            $this->reading("2026-02-01 0{$hour}:00:00");
        }

        $service = app(DataRetentionService::class);
        $deleted = $service->purge($service->cutoff(100), 2);

        $this->assertSame(['battery_monitoring' => 5, 'charger_monitoring' => 5], $deleted);
    }

    public function test_dry_run_and_too_short_retention_delete_nothing(): void
    {
        $this->reading('2026-02-01 08:00:00');

        $this->artisan('data:purge --dry-run')->expectsOutputToContain('1 baris akan dihapus')->assertSuccessful();
        $this->artisan('data:purge --days=0')->assertFailed();

        $this->assertSame(1, DB::table('battery_monitoring')->count());
        $this->assertSame(0, DB::table('monitoring_daily_stats')->count());
    }
}
