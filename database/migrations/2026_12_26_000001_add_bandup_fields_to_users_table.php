<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('user')->after('password');
            $table->string('mascot')->nullable()->after('role');
            $table->float('target_band')->nullable()->after('mascot');
            $table->unsignedSmallInteger('daily_minutes')->nullable()->after('target_band');
            $table->string('avatar_url')->nullable()->after('daily_minutes');
            $table->unsignedInteger('xp')->default(0)->after('avatar_url');
            $table->unsignedInteger('streak')->default(0)->after('xp');
            $table->date('last_active_date')->nullable()->after('streak');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role',
                'mascot',
                'target_band',
                'daily_minutes',
                'avatar_url',
                'xp',
                'streak',
                'last_active_date',
            ]);
        });
    }
};
