<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Enforce strict MySQL database level check constraints and triggers to guarantee stock never becomes negative.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            // 1. MySQL CHECK constraints
            try {
                DB::statement('ALTER TABLE inventory_stocks ADD CONSTRAINT chk_inventory_on_hand_non_negative CHECK (on_hand >= 0)');
            } catch (\Throwable $e) {
                // constraint might already exist
            }

            try {
                DB::statement('ALTER TABLE inventory_stocks ADD CONSTRAINT chk_inventory_reserved_non_negative CHECK (reserved >= 0)');
            } catch (\Throwable $e) {
                // constraint might already exist
            }

            // 2. MySQL Triggers as absolute ironclad guarantee against negative calculations
            DB::unprepared('DROP TRIGGER IF EXISTS trg_inventory_stocks_no_negative_update');
            DB::unprepared('
                CREATE TRIGGER trg_inventory_stocks_no_negative_update
                BEFORE UPDATE ON inventory_stocks
                FOR EACH ROW
                BEGIN
                    IF NEW.on_hand < 0 THEN
                        SIGNAL SQLSTATE "45000"
                        SET MESSAGE_TEXT = "Database integrity violation: Kalkulasi on_hand tidak boleh negatif.";
                    END IF;
                    IF NEW.reserved < 0 THEN
                        SIGNAL SQLSTATE "45000"
                        SET MESSAGE_TEXT = "Database integrity violation: Kalkulasi reserved tidak boleh negatif.";
                    END IF;
                END
            ');

            DB::unprepared('DROP TRIGGER IF EXISTS trg_inventory_stocks_no_negative_insert');
            DB::unprepared('
                CREATE TRIGGER trg_inventory_stocks_no_negative_insert
                BEFORE INSERT ON inventory_stocks
                FOR EACH ROW
                BEGIN
                    IF NEW.on_hand < 0 THEN
                        SIGNAL SQLSTATE "45000"
                        SET MESSAGE_TEXT = "Database integrity violation: Kalkulasi on_hand tidak boleh negatif.";
                    END IF;
                    IF NEW.reserved < 0 THEN
                        SIGNAL SQLSTATE "45000"
                        SET MESSAGE_TEXT = "Database integrity violation: Kalkulasi reserved tidak boleh negatif.";
                    END IF;
                END
            ');
        } elseif ($driver === 'pgsql') {
            try {
                DB::statement('ALTER TABLE inventory_stocks ADD CONSTRAINT chk_inventory_on_hand_non_negative CHECK (on_hand >= 0)');
            } catch (\Throwable $e) {
                // constraint might already exist
            }

            try {
                DB::statement('ALTER TABLE inventory_stocks ADD CONSTRAINT chk_inventory_reserved_non_negative CHECK (reserved >= 0)');
            } catch (\Throwable $e) {
                // constraint might already exist
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_inventory_stocks_no_negative_update');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_inventory_stocks_no_negative_insert');

            try {
                DB::statement('ALTER TABLE inventory_stocks DROP CHECK chk_inventory_on_hand_non_negative');
            } catch (\Throwable $e) {}

            try {
                DB::statement('ALTER TABLE inventory_stocks DROP CHECK chk_inventory_reserved_non_negative');
            } catch (\Throwable $e) {}
        } elseif ($driver === 'pgsql') {
            try {
                DB::statement('ALTER TABLE inventory_stocks DROP CONSTRAINT IF EXISTS chk_inventory_on_hand_non_negative');
            } catch (\Throwable $e) {}

            try {
                DB::statement('ALTER TABLE inventory_stocks DROP CONSTRAINT IF EXISTS chk_inventory_reserved_non_negative');
            } catch (\Throwable $e) {}
        }
    }
};

