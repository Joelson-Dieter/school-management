<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('calendar_terms')) {
            Schema::create('calendar_terms', function (Blueprint $t) {
                $t->id();
                $t->unsignedSmallInteger('year');
                $t->unsignedTinyInteger('term');
                $t->date('opens_on');
                $t->date('closes_on');
                $t->string('notes', 200)->nullable();
                $t->timestamps();

                $t->unique(['year', 'term']);
            });

            Schema::create('calendar_entries', function (Blueprint $t) {
                $t->id();
                $t->string('title', 150);
                $t->string('category', 12);
                $t->string('effect', 10)->default('none');          // none | closed | staff_only | half_day | open
                $t->date('starts_on');
                $t->date('ends_on');
                $t->string('start_time', 5)->nullable();
                $t->string('end_time', 5)->nullable();
                $t->string('dismissal_time', 5)->nullable();          // for a half day
                $t->string('audience', 8)->default('all');            // all | staff | parents | class
                $t->foreignId('school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
                $t->string('location', 120)->nullable();
                $t->text('description')->nullable();
                $t->string('source', 10)->default('manual');          // manual | holidays
                $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();

                $t->index(['starts_on', 'ends_on']);
            });

            Schema::create('calendar_settings', function (Blueprint $t) {
                $t->string('key', 40)->primary();
                $t->text('value')->nullable();
            });
        }

        Schema::table('users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'calendar_token')) {
                $t->string('calendar_token', 40)->nullable()->unique();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            if (Schema::hasColumn('users', 'calendar_token')) {
                $t->dropColumn('calendar_token');
            }
        });

        foreach (['calendar_settings', 'calendar_entries', 'calendar_terms'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};