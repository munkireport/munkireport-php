<?php

namespace munkireport\controller;

use \Controller, \View;
use \Machine_model;



class Clients extends Controller
{
    public function __construct()
    {
        if (! $this->authorized()) {
            // Lazy tab fragments are injected into the client page. A login HTML
            // redirect would be eval'd as a tab — return 401 plain instead.
            $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
            if (preg_match('#/clients/tab(/|\\?|$)#', $uri)) {
                header('HTTP/1.1 401 Unauthorized');
                header('Cache-Control: private, no-store');
                header('X-Content-Type-Options: nosniff');
                header('Content-Type: text/plain; charset=utf-8');
                echo 'Unauthorized';
                exit;
            }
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
     * HTML fragment for one client module tab (lazy-loaded panes).
     *
     * Tab id is whitelisted from addTabs() / conf('client_tabs') — never a path.
     *
     * @param string $serial
     * @param string $tab_id
     * @return void
     */
    public function tab($serial = '', $tab_id = '')
    {
        $serial = trim((string) $serial);
        $tab_id = trim((string) $tab_id);
        if (! authorized_for_serial($serial)) {
            header('HTTP/1.1 403 Forbidden');
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Forbidden';
            return;
        }

        // Fragment is sometimes opened directly (bookmark / pasted URL). Full-page
        // CSP lives in head.php and never runs here — lock this response down.
        header('Cache-Control: private, no-store');
        header('Vary: Cookie');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header("Content-Security-Policy: default-src 'none'; frame-ancestors 'self'");
        // Loader requires this so a login redirect / error page is never injected.
        header('X-MR-Tab-Fragment: 1');

        if ($tab_id === '' || $tab_id === 'summary' || ! preg_match('/^[A-Za-z0-9_-]+$/', $tab_id)) {
            header('HTTP/1.1 404 Not Found');
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Not found';
            return;
        }

        $machine = Machine_model::where('serial_number', $serial)->first();
        if (! $machine) {
            header('HTTP/1.1 404 Not Found');
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Not found';
            return;
        }

        $tab_list = [];
        $modules = getMrModuleObj()->loadInfo();
        $modules->addTabs($tab_list);
        $tab_list = array_merge($tab_list, conf('client_tabs', []));

        if (! isset($tab_list[$tab_id]) || ! is_array($tab_list[$tab_id])) {
            header('HTTP/1.1 404 Not Found');
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Not found';
            return;
        }

        $tab = $tab_list[$tab_id];
        $view_file = isset($tab['view']) ? (string) $tab['view'] : '';
        // View name comes from provides.yml / conf — still reject path tricks.
        if ($view_file === '' || strpos($view_file, '..') !== false || strpos($view_file, "\0") !== false) {
            header('HTTP/1.1 404 Not Found');
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Not found';
            return;
        }

        $view_vars = isset($tab['view_vars']) && is_array($tab['view_vars'])
            ? $tab['view_vars']
            : [];
        $view_vars['serial_number'] = $serial;
        $view_path = isset($tab['view_path']) ? $tab['view_path'] : conf('view_path');
        if (! is_string($view_path) || $view_path === ''
            || strpos($view_path, "\0") !== false || strpos($view_path, '..') !== false) {
            header('HTTP/1.1 404 Not Found');
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Not found';
            return;
        }

        ob_start();
        $viewObj = new View();
        $viewObj->view($view_file, $view_vars, $view_path);
        $html = ob_get_clean();

        $nonce = isset($_SESSION['g_nonce']) ? (string) $_SESSION['g_nonce'] : '';
        if ($nonce !== '' && function_exists('mr_csp_stamp_inline_script_nonces')) {
            $html = mr_csp_stamp_inline_script_nonces($html, $nonce);
        }

        header('Content-Type: text/html; charset=utf-8');
        echo $html;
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
