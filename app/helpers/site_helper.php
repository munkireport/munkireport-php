<?php

use munkireport\models\Machine_group, munkireport\lib\Modules, munkireport\lib\Dashboard;
use munkireport\lib\User;

// Munkireport version (last number is number of commits)
$GLOBALS['version'] = '5.8.2.4353';


// Return version without commit count
function get_version()
{
    return preg_replace('/(.*)\.\d+$/', '$1', $GLOBALS['version']);
}

//===============================================
// Uncaught Exception Handling
//===============================================s
function uncaught_exception_handler($e)
{
    // Dump out remaining buffered text
    if (ob_get_level()) {
        ob_end_clean();
    }

  // Get error message
    error('Uncaught Exception: '.$e->getMessage());

  // Write footer
    die(View::doFetch(conf('view_path').'partials/foot.php'));
}

function custom_error($msg = '')
{
    $vars['msg']=$msg;
    die(View::doFetch(APP_PATH.'errors/custom_error.php', $vars));
}

//===============================================
// Alerts
//===============================================s

$GLOBALS['alerts'] = array();

/**
 * Add Alert
 *
 * @param string alert message
 * @param string type (danger, warning, success, info)
 **/
function alert($msg, $type = "info")
{
    $GLOBALS['alerts'][$type][] = $msg;
}

/**
 * Add error message
 *
 * @param string message
 **/
function error($msg, $i18n = '')
{
    if ($i18n) {
        $msg = sprintf('<span data-i18n="%s">%s</span>', $i18n, $msg);
    }

    alert($msg, 'danger');
}

//===============================================
// Database
//===============================================

function getdbh()
{
    if (! isset($GLOBALS['dbh'])) {
        try {
            $conn = conf('connection');
            if($conn['options']){
                $conn['options'] = arrayToAssoc($conn['options']);
            }
            switch ($conn['driver']) {
                case 'sqlite':
                    $dsn = "sqlite:{$conn['database']}";
                    break;

                case 'mysql':
                    $dsn = "mysql:host={$conn['host']};port={$conn['port']};dbname={$conn['database']}";
                    if( empty($conn['options'])){
                      add_mysql_opts($conn);
                    }
                    break;

                default:
                    throw new \Exception("Unknown driver in config", 1);
            }
            $GLOBALS['dbh'] = new PDO(
                $dsn,
                $conn['username'],
                $conn['password'],
                $conn['options']
            );
        } catch (PDOException $e) {
            fatal('Connection failed: '.$e->getMessage());
        }

        // Set error mode
        $GLOBALS['dbh']->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Store database name in config array
        if (preg_match('/.*dbname=([^;]+)/', conf('pdo_dsn'), $result)) {
            $GLOBALS['conf']['dbname'] = $result[1];
        }
    }
    return $GLOBALS['dbh'];
}

function has_sqlite_db($connection)
{
  return find_driver($connection, 'sqlite');
}

function has_mysql_db($connection)
{
  return find_driver($connection, 'mysql');
}

function find_driver($connection, $driver)
{
  if( isset($connection['driver']) && $connection['driver'] == $driver){
    return true;
  }
  return false;
}

function dumpQuery($queryobj){
    dd(
        vsprintf(
            str_replace(['?'], ['\'%s\''], $queryobj->toSql()),
            $queryobj->getBindings()
        )
    );
}

function add_mysql_opts(&$conn){
    if ((PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION) <= "8.4" ) {
        // PHP 7.4-8.4
        $conn['options'] = [
            PDO::MYSQL_ATTR_INIT_COMMAND => sprintf('SET NAMES %s COLLATE %s', $conn['charset'], $conn['collation'])
        ];
    } else {
        // PHP 8.5+
        $conn['options'] = [
            Pdo\Mysql::ATTR_INIT_COMMAND => sprintf('SET NAMES %s COLLATE %s', $conn['charset'], $conn['collation'])
        ];
    }
  if($conn['ssl_enabled']){
    foreach(['key', 'cert', 'ca', 'capath', 'cipher'] as $ssl_opt){
      if($conn['ssl_'. $ssl_opt]){
        $conn['options'][constant('PDO::MYSQL_ATTR_SSL_'.strtoupper($ssl_opt))] = $conn['ssl_'. $ssl_opt];
      }
    }
  }
}

//===============================================
// Autoloading for Business Classes
//===============================================
// module classes end with _model
function munkireport_autoload($classname)
{
    // Switch to lowercase filename for models
    $lowercaseClassname = strtolower($classname);

    if (substr($lowercaseClassname, -6) == '_model') {
        $module = substr($lowercaseClassname, 0, -6);
        if( ! getMrModuleObj()->getmoduleModelPath($module, $model)){
            throw new Exception("Cannot load model: ".$classname, 1);
        }
        require_once($model);
    }
}

function url($url = '', $fullurl = false, $queryArray = [])
{
    $s = $fullurl ? conf('webhost') : '';
    $index_page = conf('index_page');
    $s .= conf('subdirectory').($url && $index_page ? $index_page.'/' : $index_page) . ltrim($url, '/');
    if($queryArray){
        $s .= ($index_page ? '&amp;' : '?') .http_build_query($queryArray, '', '&amp;');
    }
    return $s;
}

/**
 * Retrieve Remote IP
 *
 * X-Forwarded-For is used only when REMOTE_ADDR is a trusted proxy.
 * The walk starts at the right of that header, which is the hop closest
 * to this server, and stops at the first address that is not itself a
 * trusted proxy. An invalid hop falls back to the connection address.
 *
 * @return string IP address, or an empty string when the peer address is missing
 */
function getRemoteAddress()
{
    $remote = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    $forwarded = isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? $_SERVER['HTTP_X_FORWARDED_FOR'] : '';
    $trusted = conf('trusted_proxies', []);
    if (! is_array($trusted)) {
        $trusted = [];
    }

    return client_address($remote, $forwarded, $trusted);
}

/**
 * Resolve the client IP from a connection address and an optional
 * X-Forwarded-For header.
 *
 * @param string $remoteAddr
 * @param mixed $forwardedFor
 * @param array $trustedProxies
 * @return string
 */
function client_address($remoteAddr, $forwardedFor, array $trustedProxies)
{
    $remote = mr_normalize_ip($remoteAddr);
    if ($remote === '') {
        return '';
    }
    if ($trustedProxies === [] || ! mr_ip_is_trusted($remote, $trustedProxies)) {
        return $remote;
    }
    if (! is_string($forwardedFor) || trim($forwardedFor) === '') {
        return $remote;
    }

    $client = $remote;
    foreach (array_reverse(array_map('trim', explode(',', $forwardedFor))) as $hop) {
        $ip = mr_normalize_ip($hop);
        if ($ip === '') {
            return $remote;
        }
        if (! mr_ip_is_trusted($ip, $trustedProxies)) {
            return $ip;
        }
        $client = $ip;
    }

    return $client;
}

/**
 * Accept a plain IP, an IPv4 address with a :port, or a bracketed IPv6 address.
 *
 * @param mixed $value
 * @return string canonical IP, or an empty string when the value is not an IP
 */
function mr_normalize_ip($value)
{
    if (! is_string($value)) {
        return '';
    }
    $value = trim($value);
    if ($value === '') {
        return '';
    }
    if ($value[0] === '[') {
        if (! preg_match('/^\[([0-9A-Fa-f:.]+)\](?::\d+)?$/', $value, $match)) {
            return '';
        }
        $value = $match[1];
    } elseif (preg_match('/^(\d{1,3}(?:\.\d{1,3}){3}):\d+$/', $value, $match)) {
        $value = $match[1];
    }
    if (filter_var($value, FILTER_VALIDATE_IP) === false || inet_pton($value) === false) {
        return '';
    }

    return $value;
}

/**
 * True when $ip is an exact trusted proxy or falls inside a trusted CIDR.
 * A /0 prefix matches every address and is rejected.
 *
 * @param string $ip
 * @param array $trustedProxies
 * @return bool
 */
function mr_ip_is_trusted($ip, array $trustedProxies)
{
    $packed = @inet_pton($ip);
    if ($packed === false) {
        return false;
    }
    foreach ($trustedProxies as $entry) {
        if (! is_string($entry)) {
            continue;
        }
        $entry = trim($entry);
        if ($entry === '') {
            continue;
        }
        if (strpos($entry, '/') !== false) {
            if (mr_ip_in_cidr($packed, $entry)) {
                return true;
            }
            continue;
        }
        $other = @inet_pton($entry);
        if ($other !== false && $other === $packed) {
            return true;
        }
    }

    return false;
}

/**
 * @param string $packedIp result of inet_pton
 * @param string $cidr address/prefix
 * @return bool
 */
function mr_ip_in_cidr($packedIp, $cidr)
{
    $parts = explode('/', $cidr, 2);
    if (count($parts) !== 2 || ! ctype_digit($parts[1])) {
        return false;
    }
    $subnet = @inet_pton(trim($parts[0]));
    if ($subnet === false || strlen($subnet) !== strlen($packedIp)) {
        return false;
    }
    $bits = (int) $parts[1];
    $max = strlen($packedIp) * 8;
    if ($bits < 1 || $bits > $max) {
        return false;
    }
    $bytes = intdiv($bits, 8);
    $remainder = $bits % 8;
    if ($bytes > 0 && substr($packedIp, 0, $bytes) !== substr($subnet, 0, $bytes)) {
        return false;
    }
    if ($remainder === 0) {
        return true;
    }
    $mask = (0xFF << (8 - $remainder)) & 0xFF;

    return (ord($packedIp[$bytes]) & $mask) === (ord($subnet[$bytes]) & $mask);
}
/**
 * Return a secure url
 *
 * @param string url
 * @return string secure url
 * @author
 **/
function secure_url($url = '')
{
    $parse_url = parse_url(url($url, true));
    $parse_url['scheme'] = 'https';

    return
         ((isset($parse_url['scheme'])) ? $parse_url['scheme'] . '://' : '')
        .((isset($parse_url['user'])) ? $parse_url['user']
        .((isset($parse_url['pass'])) ? ':' . $parse_url['pass'] : '') .'@' : '')
        .((isset($parse_url['host'])) ? $parse_url['host'] : '')
        .((isset($parse_url['port'])) ? ':' . $parse_url['port'] : '')
        .((isset($parse_url['path'])) ? $parse_url['path'] : '')
        .((isset($parse_url['query'])) ? '?' . $parse_url['query'] : '')
        .((isset($parse_url['fragment'])) ? '#' . $parse_url['fragment'] : '')
        ;
}

function redirect($uri = '', $method = 'location', $http_response_code = 302)
{
    if (! preg_match('#^https?://#i', $uri)) {
        $uri = url($uri);
    }
    switch ($method) {
        case 'refresh':
            header("Refresh:0;url=".$uri);
            break;
        default:
            header("Location: ".$uri, true, $http_response_code);
            break;
    }
    exit;
}

/**
 * Get $_POST variable without error
 *
 * @return string post value
 **/
function post($what = '', $alt = '')
{
    if (array_key_exists($what, $_POST)) {
        return $_POST[$what];
    }

    return $alt;
}

/**
 * Lookup group id for passphrase
 *
 * @return integer group id
 * @author AvB
 **/
function passphrase_to_group($passphrase)
{
    $machine_group = new Machine_group;
    if ($machine_group->retrieveOne('property=? AND value=?', array('key', $passphrase))) {
        return $machine_group->groupid;
    }

    return 0;
}

/**
 * Generate GUID
 *
 * @return string guid
 * @author
 **/
function get_guid()
{
    return sprintf(
        '%04X%04X-%04X-%04X-%04X-%04X%04X%04X',
        mt_rand(0, 65535),
        mt_rand(0, 65535),
        mt_rand(0, 65535),
        mt_rand(16384, 20479),
        mt_rand(32768, 49151),
        mt_rand(0, 65535),
        mt_rand(0, 65535),
        mt_rand(0, 65535)
    );
}

/**
 * Convert an array of values to a key => value array
 * [a, b] is converted to [a => b]
 *
 * @return array assoc array
 * @author
 **/
function arrayToAssoc($array)
{
    if(count($array) % 2){
      throw new \Exception("Cannot convert array: array is of uneven length", 1);
    }
    $result = [];
    while (count($array)) {
        list($key, $value) = array_splice($array, 0, 2);
        $result[$key] = $value;
    }
    return $result;
}

/**
 * Convert a key => value array to an array of values
 * [a => b] is converted to [a, b]
 *
 * @return array array
 * @author
 **/
function assocToArray($array)
{
    $result = [];
    foreach($array as $k => $v)
    {
      $result[] = $k;
      $result[] = $v;
    }
    return $result;
}

function authorized($what)
{
    if (! isset($_SESSION)) {
        ini_set('session.use_cookies', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_path', conf('subdirectory'));
        ini_set('session.cookie_httponly', true);
        ini_set('session.cookie_samesite', "Lax");
        session_start();
    }

    // Check if we have a valid user
    if (! isset($_SESSION['role'])) {
        return false;
    }

    // Check if POST and check CSRF
    if($_SERVER['REQUEST_METHOD'] !== 'GET') {
        verifyCSRF();
    }

    // Check for a specific authorization item
    if ($what) {
        foreach (conf('authorization', array()) as $item => $roles) {
            if ($what === $item) {
                // Check if there is a matching role
                if (in_array($_SESSION['role'], $roles)) {
                    return true;
                }

                // Role not found: unauthorized!
                return false;
            }
        }
    }

    // There is no matching rule, you're authorized!
    return true;
}

function verifyCSRF()
{
    $session_token = sess_get('csrf_token');

    if(isset($_REQUEST['_token'])){
        $sent_token = $_REQUEST['_token'];
    }else{
        $sent_token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    }

    if( hash_equals($session_token, $sent_token)) return;

    // Exit with error page todo: use a json response
    jsonView($msg = ['error' => 'CSRF Token Mismatch'], $status_code = 403, $exit = true);
}



/**
 * Check if current user may access data for serial number
 *
 * @return boolean TRUE if authorized
 * @author
 **/
function authorized_for_serial($serial_number)
{
    // Make sure the reporting script is authorized
    if (isset($GLOBALS['auth']) && $GLOBALS['auth'] == 'report') {
        return true;
    }

    $user = new User;
    return $user->canAccessMachineGroup(get_machine_group($serial_number));
}

/**
 * Get machine_group
 *
 * @return integer computer group
 * @author AvB
 **/
function get_machine_group($serial_number = '')
{
    if (! isset($GLOBALS['machine_groups'][$serial_number])) {
        
        $machine_group = Reportdata_model::select('machine_group')
            ->where('serial_number', $serial_number)
            ->pluck('machine_group')
            ->first();
        $GLOBALS['machine_groups'][$serial_number] = $machine_group;
    }

    return $GLOBALS['machine_groups'][$serial_number];
}

/**
 * Get filter for machine_group membership
 *
 * @var string optional prefix default 'WHERE'
 * @var string how to address the reportdata table - default 'reportdata'
 * @return string filter clause
 * @author
 **/
function get_machine_group_filter($prefix = 'WHERE', $reportdata = 'reportdata')
{
    $sql = '';
    // Get filtered groups
    if ($groups = get_filtered_groups()) {
        $sql = sprintf(' %s %s.machine_group IN (%s) ', $prefix, $reportdata, implode(', ', $groups));
        $prefix = 'AND';
    }

    if(is_archived_filter_on()){
        $sql .= sprintf(' %s %s.archive_status = 0 ', $prefix, $reportdata);
    }elseif( is_archived_only_filter_on() ){
        $sql .= sprintf(' %s %s.archive_status != 0 ', $prefix, $reportdata);
    }

    return $sql;
}

/**
 * Get filtered groups
 *
 * @return void
 * @author
 **/
function get_filtered_groups()
{
    $out = array();

    // Get filter
    if (isset($_SESSION['filter']['machine_group']) && $_SESSION['filter']['machine_group']) {
        $filter = $_SESSION['filter']['machine_group'];
        $out = array_diff($_SESSION['machine_groups'], $filter);
    } else {
        $out = $_SESSION['machine_groups'];
    }

    // If out is empty, signal no groups
    if (! $out) {
        $out[] = -1;
    }

    return $out;
}

// Return if session filter is not set or archived filter is not empty
function is_archived_filter_on(){
    return ! isset($_SESSION['filter']['archived']) || 
                $_SESSION['filter']['archived'];
}

function is_archived_only_filter_on(){
    return isset($_SESSION['filter']['archived_only']) &&
                $_SESSION['filter']['archived_only'];
}

function storage_path($append = "")
{
    return conf('storage_path') . $append;
}


/**
 * Store event for client
 *
 * @param string $serial serial number
 * @param string $module reporting module
 * @param string $type info, error
 * @param string $msg long message
 **/
function store_event($serial, $module = '', $type = '', $msg = 'no_message', $data = '')
{
    $types = array("danger", "warning", "success", "info");
    if (! in_array($type, $types)) {
        $type = "danger";
    }
    $module = preg_replace("/[^A-Za-z0-9_\-\ .‘]/", '', $module);
    $msg = preg_replace("/[^A-Za-z0-9_\-\ .‘]/", '', $msg);

    Event_model::updateOrCreate(
        [
            'serial_number' => $serial,
            'module' => $module,
        ],
        [
            'type' => $type,
            'msg' => $msg,
            'data' => $data,
            'timestamp' => time(),
        ]
    );
}

/**
 * Delete event for client
 *
 * @param string $serial_number serial number
 * @param string $module reporting module
 **/
function delete_event($serial_number, $module = '')
{
    if (! authorized_for_serial($serial_number)) {
        return false;
    }

    $where[] = ['serial_number', $serial_number];
    if ($module) {
        $where[] = ['module', $module];
    }

    return Event_model::where($where)->delete();
}

// Truncate string
function truncate_string($string, $limit = 100, $pad = "...")
{
    if (strlen($string) <= $limit) {
        return $string;
    }

    return substr($string, 0, $limit - strlen($pad)) . $pad;
}

// Create a singleton moduleObj
function getMrModuleObj()
{
    static $moduleObj;

    if( ! $moduleObj){
      $moduleObj = new Modules;
    }

    return $moduleObj;
}

// Create a singleton dashboard
function getDashboard()
{
    static $dashboardObj;

    if( ! $dashboardObj){
      $dashboardObj = new Dashboard(conf('dashboard'));
    }

    return $dashboardObj;
}

// Generate csrf token and store in session
function getCSRF()
{
    return $_SESSION['csrf_token'];
}


/**
 * Generate a more truly "random" alpha-numeric string.
 *
 * @param  int  $length
 * @return string
 */
function random($length = 16)
{
    $string = '';

    while (($len = strlen($string)) < $length) {
        $size = $length - $len;

        $bytes = random_bytes($size);

        $string .= substr(str_replace(['/', '+', '='], '', base64_encode($bytes)), 0, $size);
    }

    return $string;
}

function jsonError($msg = '', $status_code = 400, $exit = true)
{
    jsonView(['error' => $msg], $status_code, $exit);
}


function jsonView($msg = '', $status_code = 200, $exit = false)
{

    // Check for error, adjust status code if necessary
    if(is_array($msg) && isset($msg['error']) && $msg['error'] && $status_code == 200){
        $status_code = 400;
    }

    view('json', ['msg' => $msg, 'status_code' => $status_code]);
    
    if ($exit) exit;
}

function view($file = '', $vars = '', $view_path = '')
{
    $obj = new View();
    $obj->view($file, $vars, $view_path);
}
