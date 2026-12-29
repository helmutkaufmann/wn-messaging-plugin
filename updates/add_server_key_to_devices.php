<?php

namespace Mercator\Messaging\Updates;

use Mercator\Messaging\Classes\Messenger;
use Schema;
use Winter\Storm\Database\Updates\Migration;

class AddServerKeyToDevices extends Migration
{
    public function up()
    {
        Schema::table('mercator_messaging_devices', function ($table) {
            $table->string('server_key')->nullable();
        });

        // Devices added so far belong to the current key
        if ($key = Messenger::setting('webpush', 'public_key')) {
            \DB::table('mercator_messaging_devices')->update(['server_key' => $key]);
        }
    }

    public function down()
    {
        Schema::table('mercator_messaging_devices', function ($table) {
            $table->dropColumn('server_key');
        });
    }
}
