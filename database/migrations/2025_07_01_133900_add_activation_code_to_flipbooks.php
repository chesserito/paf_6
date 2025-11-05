<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
        public function up()
        {
            Schema::table('flipbooks', function (Blueprint $table) {
                $table->string('activation_code', 16)->after('certificate'); // sin unique

            });
        }

        public function down()
        {
            Schema::table('flipbooks', function (Blueprint $table) {
                $table->dropColumn('activation_code');
            });
        }
};
