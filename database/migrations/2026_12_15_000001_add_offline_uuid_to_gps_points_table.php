<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gps_points', function (Blueprint $table) {
            $table->uuid('offline_uuid')->nullable()->after('accuracy_meters');
            $table->unique(['travel_track_id', 'offline_uuid'], 'uniq_gps_point_offline_uuid');
        });
    }

    public function down(): void
    {
        Schema::table('gps_points', function (Blueprint $table) {
            $table->dropUnique('uniq_gps_point_offline_uuid');
            $table->dropColumn('offline_uuid');
        });
    }
};
