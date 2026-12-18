<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('user_name', 150)->nullable();      // kept even if the account is deleted
                $table->string('user_roles', 100)->nullable();
                $table->string('event', 20);
                $table->string('auditable_type', 120)->nullable();
                $table->unsignedBigInteger('auditable_id')->nullable();
                $table->string('label', 255)->nullable();
                $table->string('description', 500)->nullable();
                $table->json('changes')->nullable();
                $table->string('ip', 45)->nullable();
                $table->string('url', 255)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index('created_at');
                $table->index('event');
                $table->index('user_id');
                $table->index(['auditable_type', 'auditable_id']);
            });
        }

        if (! Schema::hasTable('backup_runs')) {
            Schema::create('backup_runs', function (Blueprint $table) {
                $table->id();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->string('status', 10)->default('running');   // running | success | partial | failed
                $table->string('trigger', 15)->default('manual');   // schedule | manual | command | restore-test
                $table->string('db_file', 200)->nullable();
                $table->unsignedBigInteger('db_bytes')->default(0);
                $table->boolean('db_encrypted')->default(false);
                $table->unsignedInteger('files_total')->default(0);
                $table->unsignedInteger('files_copied')->default(0);
                $table->unsignedBigInteger('files_bytes')->default(0);
                $table->string('offsite', 10)->default('none');    // none | ok | failed
                $table->boolean('verified')->default(false);
                $table->text('message')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index('started_at');
            });
        }

        if (! Schema::hasTable('readiness_items')) {
            Schema::create('readiness_items', function (Blueprint $table) {
                $table->id();
                $table->string('item', 60)->unique();
                $table->timestamp('done_at')->nullable();
                $table->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('note', 300)->nullable();
                $table->timestamps();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable();
            }
            if (! Schema::hasColumn('users', 'last_login_ip')) {
                $table->string('last_login_ip', 45)->nullable();
            }
            if (! Schema::hasColumn('users', 'disabled_at')) {
                $table->timestamp('disabled_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('readiness_items');
        Schema::dropIfExists('backup_runs');
        Schema::dropIfExists('audit_logs');

        Schema::table('users', function (Blueprint $table) {
            foreach (['last_login_at', 'last_login_ip', 'disabled_at'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};