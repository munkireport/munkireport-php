<?php

namespace munkireport\controller;

use \Controller, \View;

class Error extends Controller
{
    public function __construct()
    {
    }

    /**
     * Client error, displays an http error page
     *
     **/
    public function client_error($status_code = 404)
    {
        // Only allow 4xx and 5xx status codes, fall back to 404
        $status_code = filter_var($status_code, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 400, 'max_range' => 599, 'default' => 404],
        ]);

        $data = array('status_code' => $status_code);

        view('error/client_error', $data);
    }
}
