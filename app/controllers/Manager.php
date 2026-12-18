<?php

namespace munkireport\controller;

use \Controller, \View, \Model, \Exception, \Reportdata_model;

class Manager extends Controller
{
    public function __construct()
    {
        // Check authorization
        $this->authorized() || jsonError('Authenticate first', 403);
        $this->authorized('delete_machine') || jsonError('You need to be manager or admin', 403);

        // Connect to database
        $this->connectDB();
    }


    //===============================================================

    public function index()
    {
        echo 'Manager';
    }

    //===============================================================

    public function delete_machine($serial_number = '')
    {
        if($_SERVER['REQUEST_METHOD'] !== 'DELETE'){
            jsonError('Unsupported HTTP Method.');
        }

        if (! $this->authorized('delete_machine')) {
            jsonError('unauthorized');
        }

        $serial_number = trim((string) $serial_number);
        require_authorized_serial($serial_number);

        // Delete machine entry from all tables
        $machine = new Model;

        // List tables (unfortunately this is not db-agnostic)
        switch ($machine->get_driver()) {
            case 'sqlite':
                $tbl_query = "SELECT name FROM sqlite_master
                    WHERE type = 'table' AND name NOT LIKE 'sqlite_%'";
                break;
            default:
                // Get database name from dsn string
                $dbname = isset(conf('connection')['database']) ? conf('connection')['database'] : '';
                if ($dbname) {
                    $tbl_query = "SELECT TABLE_NAME AS name FROM information_schema.TABLES
                    WHERE TABLE_TYPE='BASE TABLE' AND TABLE_SCHEMA=?";
                } else {
                    jsonError('Admin:delete_machine: Cannot find database name.');
                }
        }

        // Get tables
        $tables = array();
        $query_params = [];
        if ($machine->get_driver() !== 'sqlite' && isset($dbname)) {
            $query_params = [$dbname];
        }
        foreach ($machine->query($tbl_query, $query_params) as $obj) {
            if($this->isTableNameOk($obj->name)){
                $tables[] = $obj->name;
            }
        }

        // Get database handle
        $dbh = getdbh();
        $dbh->beginTransaction();

        // Affected rows counter
        $cnt = 0;

        try {
            // Delete entries
            foreach ($tables as $table) {

                // Skip tables that are not per-serial machine data
                if (in_array($table, ['cache', 'audit_mr', 'business_unit'])) {
                    continue;
                }

                $sql = "DELETE FROM $table WHERE `serial_number`=?";
                if (! $stmt = $dbh->prepare($sql)) {
                    jsonError('Prepare '.$sql.' failed');
                }
                $stmt->bindValue(1, $serial_number);
                $stmt->execute();
                $cnt += $stmt->rowCount();
            }

            $dbh->commit();
            jsonView(['status' => 'success', 'rowcount' => $cnt]);
        } catch (Exception $e) {
            jsonError(sprintf('Delete failed for table %s: %s', $table, $e->getMessage()));
        }
    }
    
    private function isTableNameOk($name)
    {
        $skip_tables = [
            'migration',
            'migrations',
            'business_unit',
            'machine_group',
            'cache',
        ];

        // Check if old table
        if(preg_match('/_orig$/', $name)){
            return false;
        }

        // Check if in skip tables
        if (in_array($name, $skip_tables)) {
            return false;
        }
        
        return true;
    }
}
