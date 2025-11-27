<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('search_synonyms', function (Blueprint $table) {
            $table->id();
            $table->string('word')->index();
            $table->string('synonym');
            $table->string('language', 10)->default('en');
            $table->timestamps();
            
            $table->unique(['word', 'synonym', 'language']);
            $table->index(['word', 'language']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('search_synonyms');
    }
};


