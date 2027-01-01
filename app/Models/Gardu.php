<?php

namespace App\Models;

use App\Support\SohFromIr;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Gardu extends Model
{
    protected $table = 'gardu';

    protected $fillable = [
        'kode',
        'nama',
        'n_bank',
        'n_batt',
        'address',
        'latitude',
        'longitude',
        'resor_id'
    ];

    public function batteries()
    {
        return $this->hasMany(Battery::class);
    }

    public function chargers()
    {
        return $this->hasMany(Charger::class);
    }

    public function batterySetting()
    {
        return $this->hasOne(BatterySetting::class, 'gardu_id');
    }

    public function resor()
    {
        return $this->belongsTo(Resor::class);
    }

    /**
     * Data gardu beserta rata-rata SOH dari pembacaan terbaru tiap sel:
     * avg_soh dari sensor, avg_soh_ir dihitung dari internal resistance.
     */
    public function scopeWithLatestSoh(Builder $query): Builder
    {
        // Indexed lookup with a stable tie-breaker for equal measurement times.
        $latestMonitoringId = DB::table('battery_monitoring')
            ->select('id')
            ->whereColumn('battery_id', 'battery.id')
            ->orderByDesc('measured_at')
            ->orderByDesc('id')
            ->limit(1);
        $columns = ['gardu.id', 'gardu.kode', 'gardu.nama', 'gardu.address', 'gardu.latitude', 'gardu.longitude', 'gardu.n_batt', 'gardu.resor_id'];

        return $query->select($columns)
            ->selectRaw('ROUND(AVG(lm.soh), 2) as avg_soh, ROUND(AVG('.SohFromIr::sql('lm.thd').'), 2) as avg_soh_ir')
            ->leftJoin('battery', 'battery.gardu_id', '=', 'gardu.id')
            ->leftJoin('battery_monitoring as lm', function ($join) use ($latestMonitoringId) {
                $join->where('lm.id', '=', $latestMonitoringId);
            })
            ->groupBy($columns);
    }
}
