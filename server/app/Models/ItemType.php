<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Item Type master (legacy ITYPEG). `code` is the single character stored on
 * `items.type`; the join is by value, not FK — see the creating migration.
 */
class ItemType extends Model
{
    protected $guarded = [];
}
