<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('cultural_events', 'poster_path')) {
            Schema::table('cultural_events', function (Blueprint $table) {
                $table->string('poster_path', 255)->nullable()->after('description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('cultural_events', 'poster_path')) {
            Schema::table('cultural_events', function (Blueprint $table) {
                $table->dropColumn('poster_path');
            });
        }
    }
};
