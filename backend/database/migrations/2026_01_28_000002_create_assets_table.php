<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAssetsTable extends Migration
{
    public function up()
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->foreignId('asset_category_id')->constrained('asset_categories')->onUpdate('cascade')->onDelete('restrict');
            $table->foreignId('location_id')->constrained('locations')->onUpdate('cascade')->onDelete('restrict');
            $table->string('status')->index();
            $table->date('purchase_date')->nullable();
            $table->decimal('purchase_price', 15, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['asset_category_id', 'location_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('assets');
    }
}

