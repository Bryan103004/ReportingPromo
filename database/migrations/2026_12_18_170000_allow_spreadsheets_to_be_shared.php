<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AllowSpreadsheetsToBeShared extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('user_spreadsheets', function (Blueprint $table) {
            $table->dropUnique('user_spreadsheets_spreadsheet_id_unique');
            $table->unique(['user_id', 'spreadsheet_id'], 'user_spreadsheets_user_id_spreadsheet_id_unique');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('user_spreadsheets', function (Blueprint $table) {
            $table->dropUnique('user_spreadsheets_user_id_spreadsheet_id_unique');
            $table->unique('spreadsheet_id', 'user_spreadsheets_spreadsheet_id_unique');
        });
    }
}
