<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddArStatusTrackingToDocumentTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        foreach (['rafaksis', 'jsm', 'pwps', 'locs'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->integer('ar_ready_count')->default(0)->after('status_email_updated_at');
                $table->dateTime('ar_ready_at')->nullable()->after('ar_ready_count');
                $table->string('ar_ready_by')->nullable()->after('ar_ready_at');
                $table->integer('ar_cancel_count')->default(0)->after('ar_ready_by');
                $table->dateTime('ar_cancel_at')->nullable()->after('ar_cancel_count');
                $table->string('ar_cancel_by')->nullable()->after('ar_cancel_at');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        foreach (['rafaksis', 'jsm', 'pwps', 'locs'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn([
                    'ar_ready_count',
                    'ar_ready_at',
                    'ar_ready_by',
                    'ar_cancel_count',
                    'ar_cancel_at',
                    'ar_cancel_by',
                ]);
            });
        }
    }
}
