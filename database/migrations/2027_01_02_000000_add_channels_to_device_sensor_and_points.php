<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * New indexes are created before the old ones are dropped: MySQL needs an
     * index on device_id for its foreign key at all times.
     */
    public function up(): void
    {
        Schema::table('device_sensor', function (Blueprint $table) {
            $table->unsignedSmallInteger('channel')->default(1);
            $table->string('name', 64)->nullable();
            $table->unique(['device_id', 'sensor_id', 'channel']);
        });

        Schema::table('device_sensor', function (Blueprint $table) {
            $table->dropUnique(['device_id', 'sensor_id']);
        });

        Schema::table('points', function (Blueprint $table) {
            $table->unsignedSmallInteger('channel')->default(1);
            $table->index(['device_id', 'sensor_id', 'channel', 'added_on'], 'points_channel_added_on_idx');
        });

        Schema::table('points', function (Blueprint $table) {
            $table->dropIndex('points_device_sensor_added_on_idx');
        });
    }

    /**
     * Fails while a device has the same sensor type on more than one channel.
     */
    public function down(): void
    {
        Schema::table('device_sensor', function (Blueprint $table) {
            $table->unique(['device_id', 'sensor_id']);
        });

        Schema::table('device_sensor', function (Blueprint $table) {
            $table->dropUnique(['device_id', 'sensor_id', 'channel']);
            $table->dropColumn(['channel', 'name']);
        });

        Schema::table('points', function (Blueprint $table) {
            $table->index(['device_id', 'sensor_id', 'added_on'], 'points_device_sensor_added_on_idx');
        });

        Schema::table('points', function (Blueprint $table) {
            $table->dropIndex('points_channel_added_on_idx');
            $table->dropColumn('channel');
        });
    }
};
