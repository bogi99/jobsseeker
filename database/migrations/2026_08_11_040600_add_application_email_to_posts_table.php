<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('posts', 'application_email')) {
            return;
        }

        Schema::table('posts', function (Blueprint $table): void {
            $table->string('application_email')->nullable()->after('application_link');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('posts', 'application_email')) {
            return;
        }

        Schema::table('posts', function (Blueprint $table): void {
            $table->dropColumn('application_email');
        });
    }
};
