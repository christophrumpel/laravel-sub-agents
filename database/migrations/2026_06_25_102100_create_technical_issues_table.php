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
        Schema::create('technical_issues', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('customer_email')->nullable()->index();
            $table->string('product_area')->index();
            $table->string('severity')->index();
            $table->string('status')->index();
            $table->text('summary');
            $table->text('resolution')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('technical_issues');
    }
};
