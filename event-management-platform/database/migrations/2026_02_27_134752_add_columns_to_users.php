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
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name')->nullable()->after('name');
            $table->string('last_name')->nullable()->after('first_name');
            $table->string('username')->nullable()->unique()->after('last_name');
            $table->string('user_type')->default('attendee')->after('username');
            $table->boolean('is_approved')->default(false)->after('user_type');
            $table->timestamp('approved_at')->nullable()->after('is_approved');
            $table->integer('age')->nullable()->after('approved_at');
            $table->string('phone')->nullable()->after('age');
            $table->string('organization_name')->nullable()->after('phone');
            $table->string('tax_id')->nullable()->after('organization_name');
            $table->timestamp('last_login_at')->nullable()->after('tax_id');
            $table->string('last_login_ip')->nullable()->after('last_login_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            //
        });
    }
};
