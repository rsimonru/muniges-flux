<?php

namespace App\Models;

use App\Models\Scopes\TownHallScope;
use App\Traits\WithExtensions;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CementeryDeath extends Model
{
    use HasFactory;
    use WithExtensions;

    protected $casts = [
        'death_date' => 'datetime',
        'service_date' => 'datetime',
        'mortuary_entry_date' => 'datetime',
        'mortuary_exit_date' => 'datetime',
    ];

    protected static function booted()
    {
        static::addGlobalScope(new TownHallScope);
    }

    /**
     * Get cementery deaths
     *
     * @param  array  $sort  (attribute => 'asc'/'desc')
     * @return mixed Collection
     */
    public static function emtGet(
        int $model_id = 0,
        int $records_in_page = 0,
        array $sort = [],
        array $filters = [],
        array $with = [],
    ) {

        $oQuery = static::select('cementery_deaths.*')
            ->leftJoin('cementery_services_types as t', 't.id', 'cementery_deaths.types_id')
            ->when($model_id > 0, function ($query) use ($model_id) {
                return $query->where('cementery_deaths.id', $model_id);
            });

        $oQuery = static::dlApplyFilters($oQuery, $filters);

        foreach ($sort as $key => $value) {
            $oQuery->orderBy($key, $value);
        }

        return static::getModelData($oQuery, $model_id, $records_in_page, $with);
    }

    public static function dlApplyFilters(
        $oQuery,
        ?array $filters = []
    ) {
        $oQuery->when(isset($filters['townhalls_id']) && ! empty($filters['townhalls_id']), function ($query) use ($filters) {
            return $query->where('cementery_deaths.townhalls_id', $filters['townhalls_id']);
        })
            ->when(isset($filters['types_id']) && ! empty($filters['types_id']), function ($query) use ($filters) {
                return $query->where('cementery_deaths.types_id', $filters['types_id']);
            })
            ->when(isset($filters['date']) && ! empty($filters['date']), function ($query) use ($filters) {
                return $query->whereBetween('cementery_deaths.created_at', $filters['date']);
            })
            ->when(isset($filters['search']) && ! empty($filters['search']), function ($query) use ($filters) {
                return $query->where(function ($query) use ($filters) {
                    $query->where('cementery_deaths.deceased_name', 'like', '%'.$filters['search'].'%')
                        ->orWhere('cementery_deaths.deceased_vat', 'like', '%'.$filters['search'].'%');
                });
            });

        return $oQuery;
    }

    public function cementery_services_type()
    {
        return $this->hasOne(CementeryServicesType::class, 'id', 'types_id');
    }
}
