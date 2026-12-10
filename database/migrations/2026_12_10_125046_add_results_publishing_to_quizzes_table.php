<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
public function up(): void
{
    Schema::table('quizzes', function (Blueprint $table) {
        $table->timestamp('results_published_at')->nullable()->after('ended_at');
        $table->string('results_mode', 10)->nullable()->after('results_published_at'); // score | review
    });
}

public function down(): void
{
    Schema::table('quizzes', function (Blueprint $table) {
        $table->dropColumn(['results_published_at', 'results_mode']);
    });
}};
