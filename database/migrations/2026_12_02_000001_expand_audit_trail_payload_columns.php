<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_trails', function (Blueprint $table) {
            $table->longText('before_data')->nullable()->change();
            $table->longText('after_data')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('audit_trails', function (Blueprint $table) {
            $table->text('before_data')->nullable()->change();
            $table->text('after_data')->nullable()->change();
        });
    }
};
