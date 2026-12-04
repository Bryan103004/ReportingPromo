<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateArStatusLogsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('ar_status_logs', function (Blueprint $table) {
            $table->id();
            $table->string('document_type'); // 'rafaksi', 'jsm', 'pwp', 'loc'
            $table->unsignedBigInteger('document_id');
            $table->string('no_raf')->nullable();
            $table->string('status'); // 'siap', 'belum_siap'
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_name');
            $table->dateTime('action_at');
            $table->timestamps();

            $table->index(['document_type', 'document_id']);
            $table->index('no_raf');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('ar_status_logs');
    }
}
