<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('remedial_groups', function (Blueprint $table) {
            // The optional line for parents written when the group is finished
            if (! Schema::hasColumn('remedial_groups', 'parent_note')) {
                $table->string('parent_note', 300)->nullable();
            }

            // true: show the progress note on the portal. false: do not.
            // null: finished before this setting existed (shown only if a note was sent).
            if (! Schema::hasColumn('remedial_groups', 'share_progress')) {
                $table->boolean('share_progress')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('remedial_groups', function (Blueprint $table) {
            foreach (['parent_note', 'share_progress'] as $column) {
                if (Schema::hasColumn('remedial_groups', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};