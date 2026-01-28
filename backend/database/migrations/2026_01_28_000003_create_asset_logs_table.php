<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAssetLogsTable extends Migration
{
    public function up()
    {
        Schema::create('asset_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->onUpdate('cascade')->onDelete('cascade');
            $table->foreignId('from_location_id')->nullable()->constrained('locations')->onUpdate('cascade')->onDelete('set null');
            $table->foreignId('to_location_id')->nullable()->constrained('locations')->onUpdate('cascade')->onDelete('set null');
            $table->string('from_status')->nullable();
            $table->string('to_status')->nullable();
            $table->string('description')->nullable();
            $table->timestamps();

            $table->index('asset_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('asset_logs');
    }
}

