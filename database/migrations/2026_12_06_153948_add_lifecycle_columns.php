<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
{
    Schema::table('quizzes', function (Blueprint $table) {
        $table->unsignedSmallInteger('late_join_minutes')->default(5)->after('duration_minutes');
        $table->timestamp('ended_at')->nullable()->after('started_at');
    });

    Schema::table('attempts', function (Blueprint $table) {
        $table->timestamp('last_seen_at')->nullable()->after('away_since');
    });
}

public function down(): void
{
    Schema::table('quizzes', function (Blueprint $table) {
        $table->dropColumn(['late_join_minutes', 'ended_at']);
    });

    Schema::table('attempts', function (Blueprint $table) {
        $table->dropColumn('last_seen_at');
    });
}
};
