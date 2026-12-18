<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class NoserialCleanOne extends Migration
{
    public function up()
    {
        $this->requireNoserialCleanAllowed();

        $capsule = new Capsule();

        // Try getting the table names for MySQL
        try {
            $tables = $capsule::select('SHOW TABLES');
        } catch (Exception $e) {
            // If it fails, get them for SQLite
            $tables = $capsule::select("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name;");
        }

        // Loop through all the tables
        foreach ($tables as $table) {

            // Process each table
            foreach ($table as $key => $value) {

                // Get all columns in table
                $columns =  $capsule::connection()->getSchemaBuilder()->getColumnListing($value);

                // If serial_number columns exists
                if (in_array('serial_number', $columns)){
                    try {
                        // Remove the NOSERIAL rows
                        $capsule::unprepared("DELETE FROM ".$value." WHERE `serial_number` = 'NOSERIAL'");
                    } catch (Exception $e) {
                        // Print warning on what failed
                        print_r("<br> Failed to remove NOSERIAL from ".$value);
                    }
                }
            }
        }
    }

    public function down()
    {
        // No going back
    }

    /**
     * Destructive DELETE across many tables. Refuse unless explicitly opted in
     * so a plain migrate cannot record this as done without cleaning, or wipe
     * by accident. Set MR_ALLOW_NOSERIAL_CLEAN=1 after counting rows and a mysqldump.
     */
    private function requireNoserialCleanAllowed()
    {
        $raw = getenv('MR_ALLOW_NOSERIAL_CLEAN');
        if (($raw === false || $raw === '') && isset($_ENV['MR_ALLOW_NOSERIAL_CLEAN'])) {
            $raw = $_ENV['MR_ALLOW_NOSERIAL_CLEAN'];
        }
        if (($raw === false || $raw === '') && function_exists('env')) {
            $raw = env('MR_ALLOW_NOSERIAL_CLEAN', null);
        }
        $normalized = is_string($raw) ? strtolower(trim($raw)) : $raw;
        if (! in_array($normalized, array('1', 'true', 'yes', 'on'), true)) {
            throw new RuntimeException(
                'NOSERIAL cleanup blocked. Count NOSERIAL rows, take a mysqldump, '
                . 'then re-run migrate with MR_ALLOW_NOSERIAL_CLEAN=1.'
            );
        }
    }
}
