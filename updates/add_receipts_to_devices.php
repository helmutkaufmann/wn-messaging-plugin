<?php

namespace Mercator\Messaging\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class AddReceiptsToDevices extends Migration
{
    public function up()
    {
        Schema::table('mercator_messaging_devices', function ($table) {
            $table->timestamp('received_at')->nullable();
            // Set by the first message that the device has not confirmed
            $table->timestamp('waiting_since')->nullable();
        });
    }

    public function down()
    {
        Schema::table('mercator_messaging_devices', function ($table) {
            $table->dropColumn(['received_at', 'waiting_since']);
        });
    }
}
