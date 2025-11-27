<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('search_stopwords', function (Blueprint $table) {
            $table->id();
            $table->string('word')->unique();
            $table->string('language', 10)->default('en');
            $table->timestamps();
            
            $table->index(['word', 'language']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('search_stopwords');
    }
};


