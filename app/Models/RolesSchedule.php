<?php

namespace App\Models;

use App\Traits\WithExtensions;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RolesSchedule extends Model
{
    use HasFactory;
    use WithExtensions;

    /**
     * Get group schedules
     *
     * @param  array  $sort  (attribute => 'asc'/'desc')
     * @return mixed Collection
     */
    public static function emtGet(
        int $model_id = 0,
        int $records_in_page = 0,
        array $sort = [],
        array $filters = [],
        array $with = ['group', 'schedule'],
        string $vcKeyBy = 'id'
    ) {

        $oQuery = static::select('roles_schedules.*')
            ->join('roles as r', 'r.id', 'roles_schedules.roles_id')
            ->when($model_id > 0, function ($query) use ($model_id) {
                return $query->where('roles_schedules.id', $model_id);
            })
            ->when(isset($filters['townhalls_id']) && ! empty($filters['townhalls_id']), function ($query) use ($filters) {
                return $query->where('r.townhalls_id', $filters['townhalls_id']);
            })
            ->when(isset($filters['roles_id']) && ! empty($filters['roles_id']), function ($query) use ($filters) {
                return $query->where('roles_schedules.roles_id', $filters['roles_id']);
            })
            ->when(isset($filters['schedules_id']) && ! empty($filters['schedules_id']), function ($query) use ($filters) {
                return $query->where('roles_schedules.schedules_id', $filters['schedules_id']);
            });
        foreach ($sort as $key => $value) {
            $oQuery->orderBy($key, $value);
        }

        // dd($oQuery->toSql());
        return static::getModelData($oQuery, $model_id, $records_in_page, $with, $vcKeyBy);
    }

    public function role()
    {
        return $this->hasOne(Role::class, 'id', 'roles_id');
    }

    public function schedule()
    {
        return $this->hasOne(Schedule::class, 'id', 'schedules_id');
    }
}
