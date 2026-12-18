<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('board_members')) {
            Schema::create('board_members', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $t->string('position', 60)->default('Member');
                $t->string('represents', 40)->nullable();
                $t->date('term_start');
                $t->date('term_end')->nullable();
                $t->boolean('active')->default(true);
                $t->string('notes', 300)->nullable();
                $t->timestamp('invited_at')->nullable();
                $t->timestamp('ended_at')->nullable();
                $t->string('end_reason', 200)->nullable();
                $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
            });

            Schema::create('board_documents', function (Blueprint $t) {
                $t->id();
                $t->string('category', 12);                               // statement | report | meeting | policy | other
                $t->string('title', 200);
                $t->string('summary', 300)->nullable();
                $t->string('source', 10);                                 // statement | generated | upload
                $t->foreignId('financial_statement_id')->nullable()->constrained('financial_statements')->nullOnDelete();
                $t->string('report_type', 20)->nullable();
                $t->unsignedTinyInteger('term')->nullable();
                $t->unsignedSmallInteger('year')->nullable();
                $t->date('meeting_date')->nullable();
                $t->unsignedSmallInteger('version')->default(1);
                $t->string('path', 255)->nullable();                      // empty for a shared statement, which keeps its own file
                $t->string('original_name', 200)->nullable();
                $t->string('mime', 100)->nullable();
                $t->unsignedInteger('size')->default(0);
                $t->string('hash', 64)->nullable();
                $t->string('status', 12)->default('published');           // published | withdrawn | superseded
                $t->timestamp('published_at')->nullable();
                $t->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('withdrawn_at')->nullable();
                $t->foreignId('withdrawn_by')->nullable()->constrained('users')->nullOnDelete();
                $t->string('withdraw_reason', 300)->nullable();
                $t->timestamps();

                $t->index(['status', 'category']);
            });

            Schema::create('board_downloads', function (Blueprint $t) {
                $t->id();
                $t->foreignId('board_document_id')->constrained('board_documents')->cascadeOnDelete();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->string('ip', 45)->nullable();
                $t->timestamp('downloaded_at')->useCurrent();

                $t->index(['user_id', 'board_document_id']);
            });
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'board', 'guard_name' => 'web']);
    }

    public function down(): void
    {
        foreach (['board_downloads', 'board_documents', 'board_members'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};