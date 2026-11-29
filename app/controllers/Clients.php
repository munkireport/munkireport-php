<?php

namespace munkireport\controller;

use \Controller, \View;
use \Machine_model;



class Clients extends Controller
{
    public function __construct()
    {
        if (! $this->authorized()) {
            redirect('auth/login');
        }

        // Connect to database
        $this->connectDB();

    }

    public function index()
    {

        $data['page'] = 'clients';

        view('client/client_list', $data);
    }

    /**
     * Get some data for serial_number
     *
     * @author AvB
     **/
    public function get_data($serial_number = '')
    {
        if (authorized_for_serial($serial_number)) {
            $machine = new \Model;

            $sql = "SELECT m.computer_name, r.remote_ip, r.archive_status as status, n.ipv4ip, n.ipv6ip
                FROM machine m
                LEFT JOIN network n ON (m.serial_number = n.serial_number)
                LEFT JOIN reportdata r ON (m.serial_number = r.serial_number)
                WHERE m.serial_number = ? ORDER BY ipv4ip DESC LIMIT 1
                ";

            jsonView($machine->query($sql, $serial_number));
        } else {
            jsonError('Not authorized for serial number', 403, false);
        }
    }

    /**
     * Retrieve links from config
     *
     * @author
     **/
    public function get_links()
    {
        $out = array();
        if (conf('vnc_link')) {
            $out['vnc'] = conf('vnc_link');
        }
        if (conf('ssh_link')) {
            $out['ssh'] = conf('ssh_link');
        }

        jsonView($out);
    }

    // ------------------------------------------------------------------------

    /**
     * Spotlight-style device search
     *
     * @return void
     **/
    public function search()
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        if (mb_strlen($q) < 2) {
            jsonView([]);
            return;
        }

        if (mb_strlen($q) > 64) {
            $q = mb_substr($q, 0, 64);
        }

        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q);
        $exact = $escaped;
        $prefix = $escaped . '%';
        $contains = '%' . $escaped . '%';
        $result_limit = 15;

        $rank_sql = "CASE
            WHEN machine.computer_name = ? OR machine.serial_number = ? THEN 0
            WHEN machine.computer_name LIKE ? ESCAPE '\\\\' THEN 1
            WHEN machine.serial_number LIKE ? ESCAPE '\\\\' THEN 2
            WHEN machine.hostname LIKE ? ESCAPE '\\\\' THEN 3
            WHEN reportdata.console_user LIKE ? ESCAPE '\\\\' OR reportdata.long_username LIKE ? ESCAPE '\\\\' THEN 4
            ELSE 9
        END";
        $rank_bindings = [$exact, $exact, $prefix, $prefix, $prefix, $prefix, $prefix];

        $prefix_results = Machine_model::select(
            'machine.serial_number',
            'machine.computer_name',
            'machine.hostname',
            'machine.machine_desc',
            'reportdata.console_user',
            'reportdata.long_username',
            'reportdata.timestamp'
        )
            ->filter()
            ->where(function ($query) use ($prefix) {
                $query->whereRaw("machine.computer_name LIKE ? ESCAPE '\\\\'", [$prefix])
                    ->orWhereRaw("machine.serial_number LIKE ? ESCAPE '\\\\'", [$prefix])
                    ->orWhereRaw("machine.hostname LIKE ? ESCAPE '\\\\'", [$prefix])
                    ->orWhereRaw("reportdata.console_user LIKE ? ESCAPE '\\\\'", [$prefix])
                    ->orWhereRaw("reportdata.long_username LIKE ? ESCAPE '\\\\'", [$prefix]);
            })
            ->orderByRaw($rank_sql, $rank_bindings)
            ->orderBy('machine.computer_name')
            ->orderBy('machine.serial_number')
            ->limit($result_limit)
            ->get()
            ->toArray();

        $results = $prefix_results;
        $missing = $result_limit - count($results);

        if ($missing > 0) {
            $existing_serials = array_column($results, 'serial_number');

            $contains_query = Machine_model::select(
                'machine.serial_number',
                'machine.computer_name',
                'machine.hostname',
                'machine.machine_desc',
                'reportdata.console_user',
                'reportdata.long_username',
                'reportdata.timestamp'
            )
                ->filter()
                ->where(function ($query) use ($contains) {
                    $query->whereRaw("machine.computer_name LIKE ? ESCAPE '\\\\'", [$contains])
                        ->orWhereRaw("machine.serial_number LIKE ? ESCAPE '\\\\'", [$contains])
                        ->orWhereRaw("machine.hostname LIKE ? ESCAPE '\\\\'", [$contains])
                        ->orWhereRaw("reportdata.console_user LIKE ? ESCAPE '\\\\'", [$contains])
                        ->orWhereRaw("reportdata.long_username LIKE ? ESCAPE '\\\\'", [$contains]);
                });

            if ($existing_serials) {
                $contains_query->whereNotIn('machine.serial_number', $existing_serials);
            }

            $contains_results = $contains_query
                ->orderByRaw($rank_sql, $rank_bindings)
                ->orderBy('machine.computer_name')
                ->orderBy('machine.serial_number')
                ->limit($missing)
                ->get()
                ->toArray();

            $results = array_merge($results, $contains_results);
        }

        jsonView($results);
    }

    /**
     * Detail page of a machine
     *
     * @param string serial
     * @return void
     * @author abn290
     **/
    public function detail($sn = '')
    {
        $data = array('serial_number' => $sn);
        $data['scripts'] = array("clients/client_detail.js");


        $machine = Machine_model::where('serial_number', $sn)
            ->first();

        // Check if machine exists/is allowed for this user to view
        if (! $machine) {
            view("client/client_dont_exist", $data);
        } else {
            view("client/client_detail", $data);
        }
    }

    // ------------------------------------------------------------------------

    /**
     * List of machines
     *
     * @param string name of view
     * @return void
     * @author abn290
     **/
    public function show($view = '')
    {
        $data['page'] = 'clients';
        // TODO: Check if view exists
        view('client/'.$view, $data);
    }
}
