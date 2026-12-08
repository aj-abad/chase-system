<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Remove the retired permissions and their role grants. */
    public function up(): void
    {
        DB::table('permissions')->where('resource', 'database-backups')->delete();
    }

    /** The pre-upgrade database archive contains the previous role grants. */
    public function down(): void
    {
    }
};
