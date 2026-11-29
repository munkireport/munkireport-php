<?php

namespace munkireport\controller;

use \Controller, \View;

class Filter extends Controller
{
    private $registered_filters;

    public function __construct()
    {
        if (! $this->authorized()) {
            redirect('auth/login');
        }

        $this->registered_filters = [
            'machine_group' => [],
            'archived' => ['yes'],
            'archived_only' => [],
            'active_days' => 0,
        ];
    }

        /**
     * Add/remove a filter entry
     *
     * Currently only for machine_groups, but could contain
     * other filters (date, model, etc.)
     *
     **/
    public function set_filter()
    {
        $out = [];

        $filter = $_POST['filter'] ?? '';
        $action = $_POST['action'] ?? '';
        $value = $_POST['value'] ?? '';

        switch ($filter) {
            case 'machine_group':
                // Convert to int
                if (is_scalar($value)) {
                    $value = intval($value);
                }
                break;
            case 'archived':
                break;
            case 'archived_only':
                break;
            case 'active_days':
                // Scalar filter (not an array) — set and return before array splice logic
                $value = in_array((int) $value, active_days_allowlist(), true) ? (int) $value : 0;
                if ($action === 'clear' || $value === 0) {
                    $_SESSION['filter']['active_days'] = 0;
                } else {
                    $_SESSION['filter']['active_days'] = $value;
                }
                $out['active_days'] = $_SESSION['filter']['active_days'];
                jsonView($out);
                return;
            default:
                jsonError('Unknown filter: '.$filter);
        }


        if (! isset($out['error'])) {
        // Create filter if it does not exist
            if (! isset($_SESSION['filter'][$filter])) {
                $_SESSION['filter'][$filter] = [];
            }

            // Find value in filter
            $key = array_search($value, $_SESSION['filter'][$filter]);

            // If key in filter: remove
            if ($key !== false) {
                array_splice($_SESSION['filter'][$filter], $key, 1);
            }

            switch ($action) {
                case 'add': // add to filter
                    $_SESSION['filter'][$filter][] = $value;
                    break;
                case 'add_all': // add to filter
                    $_SESSION['filter'][$filter] = $value;
                    break;
                case 'clear': // clear filter
                    $_SESSION['filter'][$filter] = [];
                    break;
            }

            // Return current filter array
            $out[$filter] = $_SESSION['filter'][$filter];
        }

        jsonView($out);
    }

    /**
     * Get filters
     *
     **/
    public function get_filter($filter = 'all')
    {
        if($filter == 'all'){
            jsonView($this->_render_filter());
        }
    }

    private function _render_filter()
    {
        $filter = array_merge($this->registered_filters, $_SESSION['filter'] ?? []);
        // Keep active_days allowlisted for clients (and heal a stale session value)
        $days = (int) ($filter['active_days'] ?? 0);
        $days = in_array($days, active_days_allowlist(), true) ? $days : 0;
        $filter['active_days'] = $days;
        if (isset($_SESSION['filter'])) {
            $_SESSION['filter']['active_days'] = $days;
        }
        return $filter;
    }
}
