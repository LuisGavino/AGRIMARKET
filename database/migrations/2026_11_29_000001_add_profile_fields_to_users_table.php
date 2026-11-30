<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Fields shown on the Account Settings pages. Additive and nullable: existing rows are untouched. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('gender', 30)->nullable();
            $table->date('birthday')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('address')->nullable();
            $table->string('avatar_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['gender', 'birthday', 'phone', 'country', 'address', 'avatar_path']);
        });
    }
};
