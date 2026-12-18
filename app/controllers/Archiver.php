<?php

namespace munkireport\controller;

use \Controller, \View, \Model, \Exception, \Reportdata_model;
use munkireport\lib\User;

class Archiver extends Controller
{
    public function __construct()
    {
        // Check authorization
        $this->authorized() || jsonError('Authenticate first', 403);
        $this->authorized('archive') || jsonError('You need to be archiver, manager or admin', 403);

        // Connect to database
        $this->connectDB();
    }


    //===============================================================

    public function index()
    {
        echo 'Archiver';
    }

    //===============================================================

    public function update_status($serial_number = '')
    {
        if (! isset($_POST['status'])) {
            jsonError('No status found');
        }

        $serial_number = trim((string) $serial_number);
        require_authorized_serial($serial_number);

        $changes = Reportdata_model::where('serial_number', $serial_number)
                ->update(
                    [
                        'archive_status' => intval($_POST['status']),
                    ]
                );
        jsonView(['updated' => intval($_POST['status'])]);
    }

    public function bulk_update_status()
    {
        if( ! $days = intval(post('days'))){
            jsonError('No days sent');
        }
        $expire_timestamp = time() - ($days * 24 * 60 * 60);
        $query = Reportdata_model::where('timestamp', '<', $expire_timestamp)
                ->where('archive_status', 0);

        $user = new User;
        if (! $user->isAdmin()) {
            $groups = $user->machineGroups();
            if (! is_array($groups) || $groups === []) {
                jsonView(['updated' => 0]);
                return;
            }
            $query->whereIn('machine_group', array_values($groups));
        }

        $changes = $query->update(['archive_status' => 1]);
        jsonView(['updated' => $changes]);
    }
}
