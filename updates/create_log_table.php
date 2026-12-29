<?php

namespace Mercator\Messaging\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class CreateLogTable extends Migration
{
    public function up()
    {
        Schema::create('mercator_messaging_log', function ($table) {
            $table->increments('id');
            $table->string('channel', 20);
            $table->string('recipient')->nullable();
            $table->text('message');
            $table->boolean('success')->default(false);
            $table->text('error')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('mercator_messaging_log');
    }
}
