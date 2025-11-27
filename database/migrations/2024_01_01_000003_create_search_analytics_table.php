<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('search_analytics', function (Blueprint $table) {
            $table->id();
            $table->string('query')->index();
            $table->integer('count')->default(1);
            $table->integer('results_count')->default(0);
            $table->timestamp('last_searched_at')->nullable();
            $table->timestamps();
            
            $table->index('count');
            $table->index('last_searched_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('search_analytics');
    }
};


