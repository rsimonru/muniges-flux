<?php

namespace App\Models;

use App\Traits\HasTranslations;
use App\Traits\WithExtensions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\DB;

class SportsInstallationsConfigPass extends Model
{
    use HasFactory;
    use WithExtensions;
    use HasTranslations;

    public $translatable = ['name'];

    protected $casts = [

    ];

    /**
     * Get sport installations passes config
     *
     * @param int $iModels_id
     * @param int $iRecordsInPage
     * @param array $aSort (attribute => 'asc'/'desc')
     * @param array $aFilters
     * @return mixed Collection
     *
     */
    public static function emtGet(
        int $iModels_id=0,
        int $iRecordsInPage = 0,
        array $aSort = [],
        array $aFilters = [],
        array $aWith = []
    ) {

        $oQuery = static::select('sports_installations_config_passes.*')
        ->selectRaw('count(p.id) as passes_count')
        ->leftJoin('sports_installations_resources_groups as g', 'g.id', 'sports_installations_config_passes.groups_id')
        ->leftJoin('sports_installations_passes as p', 'p.config_id', 'sports_installations_config_passes.id')
        ->when($iModels_id>0, function($query) use ($iModels_id) {
            return $query->where('sports_installations_config_passes.id', $iModels_id);
        })
        ->when(isset($aFilters['groups_id']) && !empty($aFilters['groups_id']), function($query) use ($aFilters) {
            return $query->where('sports_installations_config_passes.groups_id', $aFilters['groups_id']);
        })
        ->when(isset($aFilters['installations_id']) && !empty($aFilters['installations_id']), function($query) use ($aFilters) {
            return $query->where('g.installations_id', $aFilters['installations_id']);
        })
        ->when(isset($aFilters['day']) && !empty($aFilters['day']), function ($query) use ($aFilters) {
            $query->where('sports_installations_config_passes.from_date', '<=',$aFilters['day'])
            ->where('sports_installations_config_passes.to_date', '>=', $aFilters['day'])
            ->where('sports_installations_config_passes.'.strtolower($aFilters['day']->shortEnglishDayOfWeek), 1)
            ->whereBetween('rv.from_date',  [$aFilters['day'],$aFilters['day']->endOfDay()]);
        })
        ;

        $oQuery->groupBy('sports_installations_config_passes.id');

        foreach ($aSort as $key => $value) {
            $oQuery->orderBy($key, $value);
        }
        //$oQuery->dd();
        return static::getModelData($oQuery, $iModels_id, $iRecordsInPage, $aWith);
    }

    /**
     * Get available installations passes config
     *
     * @param array $aSort (attribute => 'asc'/'desc')
     * @param array $aFilters
     * @return mixed Collection
     *
     */
    public static function emtGetAvailable(
        array $aSort = [],
        array $aFilters = []
    ) {

        $oQuery = static::select('sports_installations_config_passes.*')
        ->selectRaw('count(p.id) as passes_count')
        ->join('sports_installations_resources_groups as g', 'g.installations_id', 'sports_installations_config_passes.installations_id')
        ->leftJoin('sports_installations_passes as p', 'p.config_id', 'sports_installations_config_passes.id')
        ->when(isset($aFilters['installations_id']) && !empty($aFilters['installations_id']), function($query) use ($aFilters) {
            return $query->where('g.installations_id', $aFilters['installations_id']);
        })
        ->where('r.states_id', config('states.active'))
        ->whereNotExists(function ($query) use ($aFilters) {
            $date = $aFilters['day']->startOfDay();
            $query->select(DB::raw(1))
            ->from('sports_installations_holidays as h')
            ->whereColumn('h.installations_id', 'g.installations_id')
            ->where('h.date', $date);
        })
        ->when(isset($aFilters['day']) && !empty($aFilters['day']), function ($query) use ($aFilters) {
            $query->where('sports_installations_config_passes.from_date', '<=',$aFilters['day'])
            ->where('sports_installations_config_passes.to_date', '>=', $aFilters['day'])
            ->where('sports_installations_config_passes.'.strtolower($aFilters['day']->shortEnglishDayOfWeek), 1);
        })
        ->when(isset($aFilters['groups_id']) && !empty($aFilters['groups_id']), function($query) use ($aFilters) {
            return $query->where('sports_installations_config_passes.groups_id', $aFilters['groups_id']);
        })
        ->when(isset($aFilters['rented']) && !empty($aFilters['rented']), function($query) {
            $query->where('r.leasable', 1);
        })
        ;
        $oQuery->groupBy('sports_installations_config_passes.id');

        foreach ($aSort as $key => $value) {
            $oQuery->orderBy($key, $value);
        }
        //$oQuery->dd();
        return $oQuery->with(['sports_installation'])->get()->keyBy('id');
    }


    public function sports_installations_resources_group() {
        return $this->hasOne(SportsInstallationsResourcesGroup::class, 'id', 'groups_id')->with('sports_installation');
    }
}
