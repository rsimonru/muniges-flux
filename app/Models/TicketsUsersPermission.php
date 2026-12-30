<?php

namespace App\Models;

use App\Traits\WithExtensions;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TicketsUsersPermission extends Model
{
    use HasFactory;
    use WithExtensions;

    public static function emtGet(
        int $model_id = 0,
        int $records_in_page = 0,
        array $sort = [],
        array $filters = [],
        array $with = []
    ) {

        $oQuery = static::select('tickets_users_permissions.*')
            ->join('users as u', 'u.id', 'tickets_users_permissions.users_id')
            ->leftJoin('shows as s', function ($join) {
                $join->on('s.id', 'tickets_users_permissions.model_id')
                    ->where('tickets_users_permissions.model', Show::class);
            })
            ->leftJoin('sports_installations as i', function ($join) {
                $join->on('i.id', 'tickets_users_permissions.model_id')
                    ->where('tickets_users_permissions.model', SportsInstallation::class);
            })
            ->when($model_id > 0, function ($query) use ($model_id) {
                return $query->where('tickets_users_permissions.id', $model_id);
            })
            ->when(isset($filters['townhalls_id']) && ! empty($filters['townhalls_id']), function ($query) use ($filters) {
                return $query->where(function ($query) use ($filters) {
                    $query->where('s.townhalls_id', $filters['townhalls_id'])
                        ->orWhere('i.townhalls_id', $filters['townhalls_id']);
                });
            })
            ->when(isset($filters['users_id']) && ! empty($filters['users_id']), function ($query) use ($filters) {
                return $query->where('tickets_users_permissions.users_id', $filters['users_id']);
            })
            ->when(isset($filters['model_id']) && ! empty($filters['model_id']), function ($query) use ($filters) {
                return $query->where('tickets_users_permissions.model_id', $filters['model_id']);
            })
            ->when(isset($filters['model']) && ! empty($filters['model']), function ($query) use ($filters) {
                return $query->where('tickets_users_permissions.model', $filters['model']);
            })
            ->when(isset($filters['name']) && ! empty($filters['name']), function ($query) use ($filters) {
                return $query->where('u.name', 'like', '%'.$filters['name'].'%');
            })
            ->when(isset($filters['active']), function ($query) {
                $query->where(function ($query) {
                    $query->whereExists(function ($query2) {
                        $query2->selectRaw(1)
                            ->from('sports_installations_schedules as sh')
                            ->whereColumn('sh.installations_id', 'i.id')
                            ->where('sh.from_date', '<=', today())
                            ->where('sh.to_date', '>=', today());
                    })
                        ->orWhere(function ($query2) {
                            $query2->where('s.from_date', '<=', today())
                                ->where('s.to_date', '>=', today());
                        });
                });
            });

        foreach ($sort as $key => $value) {
            $oQuery->orderBy($key, $value);
        }

        // $oQuery->dd();
        return static::getModelData($oQuery, $model_id, $records_in_page, $with);
    }

    public function user()
    {
        return $this->hasOne(User::class, 'id', 'users_id');
    }

    public function show()
    {
        return $this->hasOne(Show::class, 'id', 'model_id');
    }

    public function sports_installation()
    {
        return $this->hasOne(SportsInstallation::class, 'id', 'model_id');
    }
}
