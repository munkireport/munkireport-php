<?php

namespace munkireport\controller;

use \Controller, \View, \Reportdata_model;
use munkireport\models\Business_unit;
use munkireport\models\Machine_group;

class Unit extends Controller
{
    public function __construct()
    {
        if (! $this->authorized()) {
            redirect('auth/login');
        }
    }

    public function index()
    {
        // Debug session dump disabled — leaks CSRF token, role, groups, BU.
        // Re-enable locally only if you need it:
        // $data = array('session' => $_SESSION);
        // echo 'BU dashboard<pre>';
        // print_r($_SESSION);
        // return;

        header('HTTP/1.0 404 Not Found');
        die('Not Found');
    }

    /**
     * Get unit data for current user
     *
     * @author
     **/
    public function get_data()
    {
        $out = array();

        // Initiate session
        $this->authorized();

        if (isset($_SESSION['business_unit'])) {
        // Get data for this unit
            $unit = new Business_unit;
            $out = $unit->all($_SESSION['business_unit']);
        }

        jsonView($out);
    }

    /**
     * Get machine group data for current user
     *
     * @author
     **/
    public function get_machine_groups()
    {
        $out = array();

        if (isset($_SESSION['machine_groups'])) {
        // Get data for this unit
            $mg = new Machine_group;
            foreach ($_SESSION['machine_groups'] as $group) {
                if ($mg_data = $mg->all($group)) {
                    $out[] = $mg->all($group);
                } else if ($group != 0 && count($_SESSION['machine_groups']) != 0) // Not in Machine_group table
                {
                    $out[] = array(
                    'name' => 'Group '.$group,
                    'groupid' => $group);
                } else {
                    $out[] = array(
                    'name' => 'Unassigned',
                    'groupid' => $group);
                }
            }
        } else {
            $mg = new Machine_group;
            $out = $mg->all();
        }

        //Apply filter
        $groups = get_filtered_groups();
        foreach ($out as &$group) {
            $group['checked'] = in_array($group['groupid'], $groups);
        }
        unset($group);

        // Optional per-group counts (?counts=1): filter modal empty-state dimming
        // and nav badge (skip empty groups in the Ng count).
        if (! empty($_GET['counts'])) {
            $this->connectDB();
            $now = time();
            $dayWindows = active_days_allowlist();
            $select = ['machine_group', 'COUNT(*) AS cnt'];
            foreach ($dayWindows as $days) {
                $age = $days > 0
                    ? ' AND timestamp >= '.($now - ($days * 86400))
                    : '';
                $select[] = 'SUM(CASE WHEN archive_status = 0'.$age.' THEN 1 ELSE 0 END) AS a_'.$days;
                $select[] = 'SUM(CASE WHEN archive_status != 0'.$age.' THEN 1 ELSE 0 END) AS r_'.$days;
            }
            $counts = [];
            foreach (
                Reportdata_model::selectRaw(implode(', ', $select))
                    ->groupBy('machine_group')
                    ->get() as $row
            ) {
                $gid = (int) $row->machine_group;
                $bucket = [];
                foreach ($dayWindows as $days) {
                    $bucket[(string) $days] = [
                        'a' => (int) $row->{'a_'.$days},
                        'r' => (int) $row->{'r_'.$days},
                    ];
                }
                $counts[$gid] = [
                    'cnt' => (int) $row->cnt,
                    'counts' => $bucket,
                ];
            }
            $emptyCounts = [];
            foreach ($dayWindows as $days) {
                $emptyCounts[(string) $days] = ['a' => 0, 'r' => 0];
            }
            foreach ($out as &$group) {
                $gid = (int) $group['groupid'];
                $info = $counts[$gid] ?? ['cnt' => 0, 'counts' => $emptyCounts];
                $group['cnt'] = $info['cnt'];
                $group['counts'] = $info['counts'];
            }
            unset($group);
        }

        usort($out, function($a, $b) {
            return strcasecmp($a['name'], $b['name']);
        });
        
        jsonView($out);
    }

    public function listing($which = '')
    {
        if ($which && mr_is_safe_route_segment($which)) {
            $data['page'] = 'clients';
            $data['scripts'] = array("clients/client_list.js");
            $view = 'listing/'.$which;
        } else {
            $data = array('status_code' => 404);
            $view = 'error/client_error';
        }

        view($view, $data);
    }

    public function reports($which = 'default')
    {
        if ($which && mr_is_safe_route_segment($which)) {
            $data['page'] = 'clients';
            $view = 'report/'.$which;
        } else {
            $data = array('status_code' => 404);
            $view = 'error/client_error';
        }

        view($view, $data);
    }
}
