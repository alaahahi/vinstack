<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vinstack_settings', function (Blueprint $table) {
            $table->string('site_subscription_status', 32)->default('unknown');
            $table->timestamp('site_subscription_status_updated_at')->nullable();
            $table->date('site_subscription_starts_on')->nullable();
            $table->date('site_subscription_ends_on')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('vinstack_settings', function (Blueprint $table) {
            $table->dropColumn([
                'site_subscription_status',
                'site_subscription_status_updated_at',
                'site_subscription_starts_on',
                'site_subscription_ends_on',
            ]);
        });
    }
};
