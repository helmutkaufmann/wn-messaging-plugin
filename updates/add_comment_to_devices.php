<?php

namespace Mercator\Messaging\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class AddCommentToDevices extends Migration
{
    public function up()
    {
        Schema::table('mercator_messaging_devices', function ($table) {
            $table->string('comment')->nullable();
        });
    }

    public function down()
    {
        Schema::table('mercator_messaging_devices', function ($table) {
            $table->dropColumn('comment');
        });
    }
}
