<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            
            // Basic info
            $table->string('first_name');
            $table->string('last_name');
            $table->string('username')->unique()->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->integer('age')->unsigned()->nullable();
            
            // User type and approval (Registration module)
            $table->string('user_type')->default('attendee'); // attendee, event_creator, admin
            $table->boolean('is_approved')->default(false);
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users');
            
            // Contact info (Registration module)
            $table->string('phone')->nullable();
            $table->string('organization_name')->nullable();
            $table->string('tax_id')->nullable();
            
            // Status flags (Events module)
            $table->boolean('is_active')->default(true);
            $table->timestamp('vendor_approved_at')->nullable();
            $table->foreignId('vendor_approved_by')->nullable()->constrained('users');
            $table->timestamp('suspended_at')->nullable();
            $table->foreignId('suspended_by')->nullable()->constrained('users');
            $table->string('suspension_reason')->nullable();
            $table->json('vendor_settings')->nullable();
            
            // Login tracking
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip')->nullable();
            
            // Laravel defaults
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes for performance
            $table->index(['email', 'username']);
            $table->index('user_type');
            $table->index('is_approved');
            $table->index('is_active');
            $table->index('last_login_at');
            $table->index('created_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('users');
    }
};