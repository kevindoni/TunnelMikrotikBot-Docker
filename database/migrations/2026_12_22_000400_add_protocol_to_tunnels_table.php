<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('tunnels', function (Blueprint $table) {
            $table->string('protocol')->default('l2tp')->after('profile');
            $table->text('wg_private_key')->nullable()->after('protocol');
            $table->string('wg_public_key')->nullable()->after('wg_private_key');
            $table->string('wg_server_public_key')->nullable()->after('wg_public_key');
        });
    }

    public function down()
    {
        Schema::table('tunnels', function (Blueprint $table) {
            $table->dropColumn(['protocol', 'wg_private_key', 'wg_public_key', 'wg_server_public_key']);
        });
    }
};
