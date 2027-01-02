<?php

namespace App\Models;

use App\Traits\WithExtensions;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class StaffEmployeesFreeday extends Model
{
    use HasFactory;
    use WithExtensions;

    protected $casts = [
        'from_date' => 'datetime',
        'to_date' => 'datetime',
    ];

    /**
     * Get employees free days
     *
     * @param  array  $sort  (attribute => 'asc'/'desc')
     * @return mixed Collection
     */
    public static function emtGet(
        int $model_id = 0,
        int $records_in_page = 0,
        array $sort = [],
        array $filters = [],
        array $with = ['reason', 'employee']
    ) {

        $oQuery = static::select('staff_employees_freedays.*')
            ->when($model_id > 0, function ($query) use ($model_id) {
                return $query->where('staff_employees_freedays.id', $model_id);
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
        $oQuery->when(isset($filters['employees_id']) && ! empty($filters['employees_id']), function ($query) use ($filters) {
            return $query->where('staff_employees_freedays.employees_id', $filters['employees_id']);
        })
            ->when(isset($filters['townhalls_id']) && ! empty($filters['townhalls_id']), function ($query) use ($filters) {
                return $query->whereHas('employee', function ($query) use ($filters) {
                    return $query->where('townhalls_id', $filters['townhalls_id']);
                });
            })
            ->when(isset($filters['states_ids']) && ! empty($filters['states_ids']), function ($query) use ($filters) {
                return $query->whereIn('staff_employees_freedays.states_id', $filters['states_ids']);
            })
            ->when(isset($filters['reasons_id']) && ! empty($filters['reasons_id']), function ($query) use ($filters) {
                return $query->where('staff_employees_freedays.reasons_id', $filters['reasons_id']);
            })
            ->when(isset($filters['employees_ids']) && ! empty($filters['employees_ids']), function ($query) use ($filters) {
                return $query->whereIn('staff_employees_freedays.employees_id', $filters['employees_ids']);
            })
            ->when(isset($filters['reasons_ids']) && ! empty($filters['reasons_ids']), function ($query) use ($filters) {
                return $query->whereIn('staff_employees_freedays.reasons_id', $filters['reasons_ids']);
            })
            ->when(isset($filters['date']) && ! empty($filters['date']), function ($query) use ($filters) {
                return $query->where(function ($query) use ($filters) {
                    $query->whereBetween('staff_employees_freedays.from_date', $filters['date'])
                        ->orWhereBetween('staff_employees_freedays.to_date', $filters['date']);
                });
            });

        return $oQuery;
    }

    public static function emtGetSummary(
        array $filters = [],
        int $records_in_page = 0,
        array $group_by = [],
        ?array $sort = []
    ) {
        $oQuery = static::selectRaw('
            sum(if(staff_employees_freedays.states_id = '.config('constants.states.approved').', 1, 0)) as approved,
            count(*) as total
        ')
            ->join('staff_freedays_reasons as r', 'r.id', 'staff_employees_freedays.reasons_id');

        $oQuery = static::dlApplyFilters($oQuery, $filters);

        if (! empty($group_by)) {
            foreach ($group_by as $group) {
                if ($group == 'reasons_id') {
                    $oQuery->addSelect('staff_employees_freedays.reasons_id', 'r.description->'.app()->getLocale().' as reason');
                }
                $oQuery->groupBy($group);
            }

            foreach ($sort as $key => $value) {
                $oQuery->orderBy($key, $value);
            }

            return static::getModelData($oQuery, 0, $records_in_page, [], null);
        }

        return $oQuery->first();
    }

    public function employee()
    {
        return $this->hasOne(StaffEmployee::class, 'id', 'employees_id');
    }

    public function reason()
    {
        return $this->hasOne(StaffFreedaysReason::class, 'id', 'reasons_id')
            ->with('color');
    }

    public function state()
    {
        return $this->hasOne(State::class, 'id', 'states_id');
    }
}
