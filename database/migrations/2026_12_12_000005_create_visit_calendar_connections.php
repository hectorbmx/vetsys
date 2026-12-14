<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visit_calendar_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unique(['tenant_id', 'user_id']);
            $table->string('calendar_id');
            $table->text('refresh_token')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->string('sync_error')->nullable();
            $table->timestamps();
        });

        Schema::table('planned_visits', function (Blueprint $table) {
            $table->string('google_calendar_hash', 64)->nullable();
            $table->index(['tenant_id', 'created_by', 'visit_date'], 'planned_visits_owner_date_index');
        });
    }

    public function down(): void
    {
        Schema::table('planned_visits', function (Blueprint $table) {
            $table->dropIndex('planned_visits_owner_date_index');
            $table->dropColumn('google_calendar_hash');
        });
        Schema::dropIfExists('visit_calendar_connections');
    }
};
