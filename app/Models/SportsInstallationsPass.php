<?php

namespace App\Models;

use App\Traits\WithExtensions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Log;

class SportsInstallationsPass extends Model
{
    use HasFactory;
    use WithExtensions;

    protected $casts = [
        'from_date' => 'datetime:Y-m-d H:i:s',
        'to_date' => 'datetime:Y-m-d H:i:s',
        'expiration_date' => 'datetime:Y-m-d H:i:s',
        'used_at' => 'json',
        'val_data' => 'json',
    ];

    /**
     * Get sport installations reservations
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

        $oQuery = static::select('sports_installations_passes.*')
        ->join('sports_installations_config_passes as c','c.id','sports_installations_passes.config_id')
        ->join('sports_installations_resources_groups as g','g.id','c.groups_id')
        ->join('sports_installations as i','i.id','g.installations_id')
        ->when($iModels_id>0, function($query) use ($iModels_id) {
            return $query->where('sports_installations_passes.id', $iModels_id);
        })
        ->when(isset($aFilters['townhalls_id']) && !empty($aFilters['townhalls_id']), function($query) use ($aFilters) {
            return $query->where('i.townhalls_id', $aFilters['townhalls_id']);
        })
        ->when(isset($aFilters['resources_id']) && !empty($aFilters['resources_id']), function($query) use ($aFilters) {
            return $query->where('sports_installations_passes.resources_id', $aFilters['resources_id']);
        })
        ->when(isset($aFilters['groups_id']) && !empty($aFilters['groups_id']), function($query) use ($aFilters) {
            return $query->where('sports_installations_passes.groups_id', $aFilters['groups_id']);
        })
        ->when(isset($aFilters['states_id']) && !empty($aFilters['states_id']), function($query) use ($aFilters) {
            return $query->where('sports_installations_passes.states_id', $aFilters['states_id']);
        })
        ->when(isset($aFilters['states_ids']) && !empty($aFilters['states_ids']), function($query) use ($aFilters) {
            return $query->whereIn('sports_installations_passes.states_id', $aFilters['states_ids']);
        })
        ->when(isset($aFilters['installations_id']) && !empty($aFilters['installations_id']), function($query) use ($aFilters) {
            return $query->where('g.installations_id', $aFilters['installations_id']);
        })
        ->when(isset($aFilters['name']) && !empty($aFilters['name']), function($query) use ($aFilters) {
            $query->where('sports_installations_passes.name', 'like', '%'.$aFilters['name'].'%');
        })
        ->when(isset($aFilters['expiration_date']) && !empty($aFilters['expiration_date']), function($query) use ($aFilters) {
            return $query->whereBetween('sports_installations_passes.expiration_date', $aFilters['expiration_date']);
        })
        ->when(isset($aFilters['date']) && !empty($aFilters['date']), function ($query) use ($aFilters) {
            return $query->where(function ($query) use ($aFilters){
                $query->whereBetween('sports_installations_passes.from_date', $aFilters['date'])
                    ->orWhereBetween('sports_installations_passes.to_date', $aFilters['date']);
            });
        })
        ->when(isset($aFilters['day']) && !empty($aFilters['day']), function ($query) use ($aFilters) {
            $day_end = $aFilters['day']->clone()->endOfDay();
            $query->whereBetween('sports_installations_passes.from_date',  [$aFilters['day'],$day_end]);
        })
        ->when(isset($aFilters['search']) && !empty($aFilters['search']), function ($query) use ($aFilters) {
            return $query->where(function ($query) use ($aFilters){
                $query->where('sports_installations_passes.name', 'like', '%'.$aFilters['search'].'%')
                    ->orWhere('sports_installations_passes.billing_code', 'like', '%'.$aFilters['search'].'%');
            });
        })
        ;

        foreach ($aSort as $key => $value) {
            $oQuery->orderBy($key, $value);
        }
        //$oQuery->dd();
        return static::getModelData($oQuery, $iModels_id, $iRecordsInPage, $aWith);
    }

    public function save($params = array(), $options = array(), $do_log = true)
    {
        if ($this->id>0) {
            parent::save($options); // Calls Default Save
            return $this->id;
        } else {
            $group = $this->sports_installations_config_pass->sports_installations_resources_group;

            $this->billing_code = '';
            parent::save($options); // Calls Default Save
            if ($params['amount']>0) {
                // New billing code
                $bcode = new TreasuryBillingCode();
                $bcode->townhalls_id = session('townhall')->id;
                $bcode->vat = $this->vat;
                $bcode->passport = 0;
                $bcode->thirdparty = $this->name;
                $bcode->procedures_id = $group->sports_installation->procedures_id;
                $bcode->model = get_class($this);
                $bcode->models_id = $this->id;
                $bcode->liquidation = $this->id;
                $bcode->record = '';
                $bcode->observations = trans_choice('sports.passes',1).' '.$group->sports_installation->name.' - '.$this->sports_installations_config_pass->name;
                $bcode->states_id = config('states.pending');
                $bcode->amount = $params['amount'];
                $bcode->save();

                $this->billing_code = $bcode->code;
                parent::save($options); // Calls Default Save
            }
            return $this->id;
        }
    }

    public function sports_installations_config_pass() {
        return $this->hasOne(SportsInstallationsConfigPass::class, 'id', 'config_id');
    }
    public function state() {
        return $this->hasOne(State::class, 'id', 'states_id');
    }
    public function treasury_billing_code() {
        return $this->hasOne(TreasuryBillingCode::class, 'code', 'billing_code')
        ->where('treasury_billing_codes.townhalls_id',session('townhall')->id)
        ->with('state');
    }

}
