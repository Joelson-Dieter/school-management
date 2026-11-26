<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Contact details and preferences for parent accounts
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 20)->nullable();
            }
            if (! Schema::hasColumn('users', 'notify_sms')) {
                $table->boolean('notify_sms')->default(true);
            }
            if (! Schema::hasColumn('users', 'notify_email')) {
                $table->boolean('notify_email')->default(true);
            }
        });

        if (! Schema::hasTable('notification_messages')) {
            Schema::create('notification_messages', function (Blueprint $table) {
                $table->id();
                $table->string('type', 20)->index();
                $table->string('channel', 6);
                $table->string('recipient', 150);
                $table->string('recipient_name', 100)->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
                $table->string('subject', 200)->nullable();
                $table->text('body');
                $table->string('status', 10)->default('queued');
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->string('provider_id', 60)->nullable()->index();
                $table->string('cost', 30)->nullable();
                $table->string('error', 255)->nullable();
                $table->string('dedupe_key', 150)->nullable()->unique();
                $table->json('payload')->nullable();
                $table->timestamp('send_after')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['status', 'send_after']);
                $table->index('student_id');
            });
        }

        if (! Schema::hasTable('notification_templates')) {
            Schema::create('notification_templates', function (Blueprint $table) {
                $table->id();
                $table->string('type', 20);
                $table->string('channel', 6);
                $table->string('subject', 200)->nullable();
                $table->text('body');
                $table->boolean('enabled')->default(true);
                $table->timestamps();

                $table->unique(['type', 'channel']);
            });
        }

        if (! Schema::hasTable('notification_settings')) {
            Schema::create('notification_settings', function (Blueprint $table) {
                $table->string('key', 60)->primary();
                $table->text('value')->nullable();
                $table->timestamp('updated_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_settings');
        Schema::dropIfExists('notification_templates');
        Schema::dropIfExists('notification_messages');

        Schema::table('users', function (Blueprint $table) {
            foreach (['phone', 'notify_sms', 'notify_email'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};