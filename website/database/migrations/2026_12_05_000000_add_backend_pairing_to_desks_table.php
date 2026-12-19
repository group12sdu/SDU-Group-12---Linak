<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('desks', function (Blueprint $table) {
            $table->string('backend_session_secret')->nullable()->unique();
            $table->timestamp('backend_paired_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('desks', function (Blueprint $table) {
            $table->dropUnique(['backend_session_secret']);
            $table->dropColumn(['backend_session_secret', 'backend_paired_at']);
        });
    }
};
