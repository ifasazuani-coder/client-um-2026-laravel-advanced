<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Local databases may already have these indexes from the earlier migration.
        foreach (['facility_id', 'tenant_id'] as $column) {
            $columns = [$column, 'starts_at'];

            if (! Schema::hasIndex('bookings', $columns)) {
                Schema::table('bookings', fn (Blueprint $table) => $table->index($columns));
            }
        }
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['facility_id', 'starts_at']);
            $table->dropIndex(['tenant_id', 'starts_at']);
        });
    }
};
