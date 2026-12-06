<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Bank — sourced from cn-db `acc.bank`. */
class AccountingBank extends Model
{
    protected $table = 'acc_banks';

    protected $guarded = [];
}
