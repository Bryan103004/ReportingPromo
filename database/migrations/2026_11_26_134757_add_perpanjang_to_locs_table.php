<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPerpanjangToLocsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('locs', function (Blueprint $table) {
            //
            $table->boolean('bisa_diperpanjang')->default(false)->after('no_raf_referensi');
            $table->boolean('sudah_diperpanjang')
                  ->storedAs('no_raf_referensi IS NOT NULL')
                  ->after('bisa_diperpanjang');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('locs', function (Blueprint $table) {
            //
            $table->dropColumn(['bisa_diperpanjang', 'sudah_diperpanjang']);
        });
    }
}
