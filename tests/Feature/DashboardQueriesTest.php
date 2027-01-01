<?php

namespace Tests\Feature;

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ResorDashboardController;
use App\Models\Resor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class DashboardQueriesTest extends TestCase
{
    use RefreshDatabase;

    private function seedLocations(): void
    {
        DB::table('daop')->insert(['id' => 1, 'nama' => 'Test', 'wilayah' => 'Test']);
        foreach ([1, 2] as $id) {
            DB::table('resor')->insert([
                'id' => $id, 'nama' => 'Resor '.$id, 'alamat' => 'Test', 'n_asset' => 1, 'daop_id' => 1,
            ]);
            DB::table('gardu')->insert([
                'id' => $id, 'kode' => 'G'.$id, 'nama' => 'Gardu '.$id,
                'n_bank' => 1, 'n_batt' => 3, 'address' => 'Test',
                'latitude' => 0, 'longitude' => 0, 'resor_id' => $id,
            ]);
        }
    }

    public function test_dashboard_uses_latest_time_then_id_and_preserves_empty_gardu(): void
    {
        $this->seedLocations();
        foreach ([1, 2, 3] as $id) {
            DB::table('battery')->insert([
                'id' => $id, 'serial_no' => 'B'.$id, 'merk' => 'Test',
                'kapasitas' => 100, 'pemasangan' => '2026-01-01', 'status' => 'active', 'gardu_id' => 1,
            ]);
        }
        foreach ([[1, '2026-09-01', 10], [1, '2026-09-02', 60], [1, '2026-09-02', 80],
            [1, '2026-08-01', 20], [2, '2026-09-01', 100]] as [$battery, $date, $soh]) {
            DB::table('battery_monitoring')->insert([
                'battery_id' => $battery, 'measured_at' => $date.' 00:00:00',
                'volt' => 12, 'thd' => 0, 'temp' => 25, 'soc' => 100, 'soh' => $soh,
            ]);
        }

        $gardu = app(DashboardController::class)->dashboard()->getData()['gardu']->keyBy('id');
        $this->assertCount(2, $gardu);
        $this->assertEquals(90, $gardu[1]->avg_soh);
        $this->assertNull($gardu[2]->avg_soh);

        $scoped = app(ResorDashboardController::class)->index(Resor::findOrFail(1))->getData()['gardu'];
        $this->assertSame([1], $scoped->pluck('id')->all());
        $this->assertEquals(90, $scoped->first()->avg_soh);
    }

    public function test_dashboards_show_ir_based_and_sensor_soh_separately(): void
    {
        $this->seedLocations();
        // Sel 3: IR 0 berarti sensor rusak, tidak boleh dihitung sebagai SOH 100%
        foreach ([1 => 3.30, 2 => 8.875, 3 => 0] as $id => $ir) {
            DB::table('battery')->insert([
                'id' => $id, 'serial_no' => 'B'.$id, 'merk' => 'Test',
                'kapasitas' => 100, 'pemasangan' => '2026-01-01', 'status' => 'active', 'gardu_id' => 1,
            ]);
            DB::table('battery_monitoring')->insert([
                'battery_id' => $id, 'measured_at' => '2026-09-01 00:00:00',
                'volt' => 12, 'thd' => $ir, 'temp' => 25, 'soc' => 100, 'soh' => 92,
            ]);
        }

        $this->withSession(['auth_user' => ['role' => 'admin', 'username' => 'admin']]);
        foreach (['/dashboard', '/dashboard/resor/1'] as $url) {
            $response = $this->get($url)->assertOk()
                ->assertSeeInOrder(['SOH Eksperimen (IR)', '75.0%', 'SOH Sensor', 'belum tervalidasi', '92.0%']);
            $this->assertEqualsWithDelta(75, $response->viewData('gardu')->firstWhere('id', 1)->avg_soh_ir, 0.05); // thd disimpan 2 desimal di MySQL
        }
        $this->assertNull($this->get('/dashboard')->viewData('gardu')->firstWhere('id', 2)->avg_soh_ir);
    }

    public function test_map_shows_open_alarms_and_links_to_matching_logger_list(): void
    {
        $this->seedLocations();
        $log = fn (int $gardu, string $type, string $lifecycle, int $day) => DB::table('logger')->insert([
            'occurred_at' => "2026-09-0{$day} 00:00:00", 'device_type' => 'battery', 'resor_id' => $gardu, 'gardu_id' => $gardu,
            'message' => "Pesan {$type} {$day}", 'status' => $type === 'alarm' ? 'alarm' : 'warning', 'alarm_type' => $type,
            'lifecycle_status' => $lifecycle, 'action' => $lifecycle === 'open' ? 'coming' : 'handled',
        ]);
        $log(1, 'alarm', 'open', 1);
        $log(1, 'warning', 'open', 2);
        $log(1, 'warning', 'open', 3);
        $log(1, 'sensor_fault', 'open', 4);
        $log(1, 'alarm', 'confirm', 5);
        $log(1, 'alarm', 'closed', 6);

        $this->withSession(['auth_user' => ['role' => 'admin', 'username' => 'admin']]);
        $gardu = $this->get('/dashboard')->assertOk()->assertSee('gardu-alarm-badge')->viewData('gardu')->keyBy('id');

        $alarms = $gardu[1]->alarms;
        $this->assertSame([4, 1, 2, 1], [$alarms['total'], $alarms['alarm'], $alarms['warning'], $alarms['sensor_fault']]);
        $this->assertSame(['Pesan sensor_fault 4', 'Pesan warning 3', 'Pesan warning 2'], array_column($alarms['latest'], 'message'));
        $this->assertSame(0, $gardu[2]->alarms['total']);

        $logs = $this->get($gardu[1]->logger_url)->assertOk()->viewData('logs');
        $this->assertSame($alarms['total'], $logs->total());
        $this->assertSame(0, $this->get($gardu[2]->logger_url)->assertOk()->viewData('logs')->total());
    }

    public function test_close_recovered_respects_filters_resor_and_event_time(): void
    {
        $this->seedLocations();
        $log = fn (int $id, int $gardu, string $lifecycle, ?string $cleared, ?string $code = 'battery_temp_max') => DB::table('logger')->insert([
            'id' => $id, 'occurred_at' => '2026-09-01 00:00:00', 'device_type' => 'battery', 'resor_id' => $gardu, 'gardu_id' => $gardu,
            'message' => 'Test', 'status' => 'alarm', 'alarm_type' => 'alarm', 'alarm_code' => $code, 'cleared_at' => $cleared,
            'lifecycle_status' => $lifecycle, 'action' => $lifecycle === 'open' ? 'coming' : 'handled',
            'confirmed_at' => $lifecycle === 'confirm' ? '2026-09-01 01:00:00' : null,
        ]);
        $log(1, 1, 'open', '2026-09-02 00:00:00');
        $log(2, 1, 'confirm', '2026-09-02 00:00:00');
        $log(3, 1, 'open', null);                            // masih aktif
        $log(4, 2, 'open', '2026-09-02 00:00:00');           // resor lain
        $log(5, 1, 'open', null, null);                      // tanpa siklus pulih
        $status = fn () => DB::table('logger')->orderBy('id')->pluck('lifecycle_status')->all();

        $this->withSession(['auth_user' => ['role' => 'user', 'username' => 'u', 'allowed_resor_id' => 1]]);
        $this->assertSame(2, $this->get('/logger/resor/1')->assertOk()->viewData('recoveredCount'));
        $this->patch('/logger/resor/2/close-recovered')->assertRedirect(route('monitoring.resor', ['resor' => 1]));
        $this->assertSame('open', $status()[3]);

        $this->patch('/logger/resor/1/close-recovered', ['status' => 'open'])->assertSessionHas('success', '1 alarm yang sudah pulih berhasil ditutup.');
        $this->assertSame(['closed', 'confirm', 'open', 'open', 'open'], $status());
        $this->patch('/logger/resor/1/close-recovered');
        $this->assertSame(['closed', 'closed', 'open', 'open', 'open'], $status());
        $this->assertSame('2026-09-01 01:00:00', DB::table('logger')->where('id', 2)->value('confirmed_at'));

        $this->withSession(['auth_user' => ['role' => 'admin', 'username' => 'admin']]);
        $this->patch('/logger/close-recovered', ['status' => 'salah'])->assertSessionHasErrors('status');
        $this->patch('/logger/close-recovered', ['gardu_id' => 2]);
        $this->assertSame('closed', $status()[3]);
        $this->patch(route('logger.submit', ['resor' => 1, 'logger' => 3]), ['action' => 'confirm']);
        $this->assertSame(['2026-09-01 00:00:00'], DB::table('logger')->distinct()->pluck('occurred_at')->all());
    }

    public function test_notification_counts_preserve_status_action_and_resor_filters(): void
    {
        $this->seedLocations();
        foreach ([[1, 'warning', 'coming'], [1, 'alarm', 'coming'], [2, 'alarm', 'coming'],
            [1, 'warning', 'handled'], [1, 'info', 'coming']] as [$resor, $status, $action]) {
            DB::table('logger')->insert([
                'occurred_at' => '2026-09-01 00:00:00', 'device_type' => 'other',
                'resor_id' => $resor, 'message' => 'Test', 'status' => $status, 'action' => $action,
            ]);
        }
        foreach ([['admin', null, 1, 2], ['user', 1, 1, 1], ['user', 2, 0, 1]] as [$role, $resor, $warnings, $alarms]) {
            session(['auth_user' => ['role' => $role, 'allowed_resor_id' => $resor]]);
            $view = View::make('partials.header');
            View::callComposer($view);
            $data = $view->getData();
            $this->assertSame($warnings, $data['warningCount']);
            $this->assertSame($alarms, $data['alarmCount']);
            $this->assertSame($warnings + $alarms, $data['notificationCount']);
            $this->assertCount($warnings + $alarms, $data['latestNotifications']);
        }
    }
}
