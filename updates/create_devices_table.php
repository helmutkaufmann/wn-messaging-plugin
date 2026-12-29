<?php

namespace Mercator\Messaging\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class CreateDevicesTable extends Migration
{
    public function up()
    {
        Schema::create('mercator_messaging_devices', function ($table) {
            $table->increments('id');
            $table->string('name', 100);
            $table->text('endpoint');
            $table->string('endpoint_hash', 64)->unique();
            $table->string('public_key');
            $table->string('auth_token');
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('mercator_messaging_devices');
    }
}
