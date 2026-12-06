<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeamLeader extends Model
{
    protected $guarded = [];

    public function warehouseManifests()
    {
        return $this->hasMany(WarehouseManifest::class, 'team_lead_id');
    }

    public function dispatchClearings()
    {
        return $this->hasMany(DispatchClearing::class, 'team_lead_id');
    }

    public function picklists()
    {
        return $this->hasMany(Picklist::class, 'team_lead_id');
    }
}
