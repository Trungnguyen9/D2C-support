<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicateUserIds = DB::table('tenant_user_memberships')
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('user_id');

        foreach ($duplicateUserIds as $userId) {
            $membershipIds = DB::table('tenant_user_memberships')
                ->where('user_id', $userId)
                ->orderByRaw("CASE WHEN role = 'tenant_admin' AND is_active = 1 THEN 0 WHEN is_active = 1 THEN 1 ELSE 2 END")
                ->orderBy('id')
                ->pluck('id');

            DB::table('tenant_user_memberships')
                ->whereIn('id', $membershipIds->skip(1))
                ->delete();
        }

        Schema::table('tenant_user_memberships', function (Blueprint $table): void {
            $table->unique('user_id', 'uq_tum_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_user_memberships', function (Blueprint $table): void {
            $table->dropUnique('uq_tum_user_id');
        });
    }
};