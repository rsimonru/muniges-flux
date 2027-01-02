<?php

namespace App\Models;

use App\Traits\WithExtensions;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class StaffAreasOwner extends Model
{
    use HasFactory;
    use WithExtensions;

    protected $fillable = [
        'areas_id',
        'users_id',
    ];

    /**
     * Get areas owners
     *
     * @param  array  $sort  (attribute => 'asc'/'desc')
     * @return mixed Collection
     */
    public static function emtGet(
        int $model_id = 0,
        int $records_in_page = 0,
        array $sort = [],
        array $filters = [],
        array $with = []
    ) {

        $oQuery = static::select('staff_areas_owners.*')
            ->when($model_id > 0, function ($query) use ($model_id) {
                return $query->where('staff_areas_owners.id', $model_id);
            })
            ->when(isset($filters['areas_id']) && ! empty($filters['areas_id']), function ($query) use ($filters) {
                return $query->where('staff_areas_owners.areas_id', $filters['areas_id']);
            })
            ->when(isset($filters['users_id']) && ! empty($filters['users_id']), function ($query) use ($filters) {
                return $query->where('staff_areas_owners.users_id', $filters['users_id']);
            });

        foreach ($sort as $key => $value) {
            $oQuery->orderBy($key, $value);
        }

        return static::getModelData($oQuery, $model_id, $records_in_page, $with);
    }

    /**
     * Overload model save.
     */
    public function save(array $options = [], $do_log = true)
    {
        $ownersareas = StaffAreasOwner::where('users_id', $this->users_id)->where('areas_id', $this->areas_id)->get();
        if (length($ownersareas) == 0) {
            parent::save($options);
        }
    }
}
