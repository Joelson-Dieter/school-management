<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('announcements')) {
            Schema::create('announcements', function (Blueprint $table) {
                $table->id();
                $table->string('title', 150);
                $table->text('body');
                $table->string('audience_type', 10)->default('all');   // all | grades | sections
                $table->json('audience_ids')->nullable();
                $table->string('audience_label', 200)->nullable();
                $table->json('channels');                              // sms, email, portal
                $table->boolean('urgent')->default(false);
                $table->timestamp('send_at')->nullable();
                $table->string('status', 12)->default('draft');       // draft | published | cancelled
                $table->timestamp('published_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('sender_label', 150)->nullable();
                $table->unsignedInteger('learner_count')->default(0);
                $table->unsignedInteger('sms_count')->default(0);
                $table->unsignedInteger('email_count')->default(0);
                $table->unsignedInteger('no_contact_count')->default(0);
                $table->timestamps();

                $table->index('status');
                $table->index('published_at');
            });
        }

        // Link outbox messages to the announcement that created them
        Schema::table('notification_messages', function (Blueprint $table) {
            if (! Schema::hasColumn('notification_messages', 'announcement_id')) {
                $table->foreignId('announcement_id')->nullable()->constrained('announcements')->nullOnDelete();
                $table->index('announcement_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('notification_messages', function (Blueprint $table) {
            if (Schema::hasColumn('notification_messages', 'announcement_id')) {
                $table->dropConstrainedForeignId('announcement_id');
            }
        });

        Schema::dropIfExists('announcements');
    }
};