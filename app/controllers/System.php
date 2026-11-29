<?php
namespace munkireport\controller;

use \Controller, \View;
use munkireport\lib\Database;
use munkireport\lib\Widgets;
use munkireport\lib\Modules;
class System extends Controller
{
    public function __construct()
    {
        if (! $this->authorized()) {
            die('Authenticate first.'); // Todo: return json?
        }

        if (! $this->authorized('global')) {
            die('You need to be admin');
        }

        // Status JSON is admin diagnostics — never cache in shared proxies.
        if (! headers_sent()) {
            header('Cache-Control: private, no-store');
            header('X-Content-Type-Options: nosniff');
        }
    }

    //===============================================================

    /**
     * DataBase
     *
     * Get Database info and status
     *
     */
    public function DataBaseInfo()
    {
        $conn = conf('connection');
        if (! is_array($conn)) {
            $conn = array();
        }

        // Configured driver even when connect fails (PDO ATTR_DRIVER_NAME is unavailable then).
        $configuredDriver = isset($conn['driver']) ? (string) $conn['driver'] : '';

        $out = array(
            'db.driver' => $configuredDriver,
            'db.connectable' => false,
            'db.writable' => false,
            'db.size' => '',
            'db.host' => $this->dbConnDisplay($conn, 'host'),
            'db.port' => $this->dbConnDisplay($conn, 'port'),
            'db.name' => isset($conn['database']) ? (string) $conn['database'] : '',
            'db.user' => $this->dbConnDisplay($conn, 'username'),
            'version' => ''
        );

        $db = new Database(is_array($conn) ? $conn : array());
        //echo '<pre>'; var_dump($db);
        if ($db->connect()) {
            $out['db.connectable'] = true;
            $liveDriver = $db->get_driver();
            if (is_string($liveDriver) && $liveDriver !== '') {
                $out['db.driver'] = $liveDriver;
            }

            if ($db->isWritable()) {
                $out['db.writable'] = true;
            } else {
                $out['db.error'] = (string) $db->getError();
            }
            $out['db.size'] = $db->size();
            $out['version'] = $db->get_version();

        } else {
            // db.error, not error: jsonView() turns a truthy error key into HTTP 400
            // and the panel would hide host/user just when they are needed.
            $out['db.error'] = (string) $db->getError();
        }
        //echo '<pre>'; var_dump($db);
        // Get engine
        // Get permissions
        // Do a write
        // Do a read
        // Get tables
        // Get size
        jsonView($out);
    }

    //===============================================================

    /**
     * Application configuration status (no secrets).
     */
    public function AppInfo()
    {
        $version = (string) $GLOBALS['version'];
        $timezone = conf('timezone');
        if ($timezone === null || $timezone === false || $timezone === '') {
            $timezone = date_default_timezone_get();
        }

        $debug = (bool) conf('debug');
        $local = conf('local');
        $localWritable = is_string($local) && $local !== '' && is_dir($local) && is_writable($local);
        $encKey = conf('encryption_key');
        $encSet = is_string($encKey) && $encKey !== '';

        // Origin lock: status only — never return ORIGIN_SECRET.
        $originLock = function_exists('mr_require_cloudflare_enabled')
            ? mr_require_cloudflare_enabled()
            : false;
        $publicHosts = function_exists('mr_public_hosts') ? mr_public_hosts() : array();
        $publicHostValue = $publicHosts !== array() ? implode(', ', $publicHosts) : 'not_set';
        $secretRaw = getenv('ORIGIN_SECRET');
        $secretOk = is_string($secretRaw) && strlen($secretRaw) >= 16;
        $originIncomplete = $originLock && ($publicHosts === array() || ! $secretOk);

        // Version is shown once in the page title label; keep it out of the App panel rows.
        jsonView(array(
            'rows' => array(
                array('i18n' => 'system.app.timezone', 'value' => (string) $timezone, 'level' => ''),
                array('i18n' => 'system.app.debug', 'value' => $debug ? 'on' : 'off', 'level' => $debug ? 'warning' : 'success'),
                array('i18n' => 'system.app.local_writable', 'value' => $localWritable, 'level' => $localWritable ? '' : 'danger'),
                array('i18n' => 'system.app.encryption_key', 'value' => $encSet ? 'set' : 'not_set', 'level' => $encSet ? 'success' : 'danger'),
                array(
                    'i18n' => 'system.app.origin_lock',
                    'value' => $originLock ? 'on' : 'off',
                    'level' => $originIncomplete ? 'danger' : ($originLock ? 'success' : 'default'),
                ),
                array(
                    'i18n' => 'system.app.public_host',
                    'value' => $publicHostValue,
                    'level' => ($originLock && $publicHosts === array()) ? 'danger' : ($publicHosts === array() ? 'default' : ''),
                ),
                array(
                    'i18n' => 'system.app.origin_secret',
                    'value' => $secretOk ? 'set' : 'not_set',
                    'level' => ($originLock && ! $secretOk) ? 'danger' : ($secretOk ? 'success' : 'default'),
                ),
            ),
            'version' => $version,
        ));
    }

    //===============================================================

    /**
     * Server / runtime status (no secrets).
     */
    public function ServerInfo()
    {
        $timezone = conf('timezone');
        if ($timezone === null || $timezone === false || $timezone === '') {
            $timezone = date_default_timezone_get();
        }

        try {
            $dt = new \DateTime('now', new \DateTimeZone((string) $timezone));
            $now = $dt->format('Y-m-d H:i:s T');
        } catch (\Exception $e) {
            $now = date('Y-m-d H:i:s T');
        }

        $https = SslRequest();
        $software = isset($_SERVER['SERVER_SOFTWARE']) ? (string) $_SERVER['SERVER_SOFTWARE'] : '';
        if ($software === '') {
            $software = 'Unknown';
        }

        jsonView(array(
            'rows' => array(
                array('i18n' => 'system.server.sapi', 'value' => (string) php_sapi_name(), 'level' => ''),
                array('i18n' => 'system.server.software', 'value' => $software, 'level' => ''),
                array('i18n' => 'system.server.os', 'value' => php_uname('s') . ' ' . php_uname('r'), 'level' => ''),
                array('i18n' => 'system.server.https', 'value' => $https, 'level' => $https ? '' : 'warning'),
                array('i18n' => 'system.server.timezone', 'value' => (string) $timezone, 'level' => ''),
                array('i18n' => 'system.server.time', 'value' => $now, 'level' => ''),
            ),
        ));
    }

    //===============================================================

    /**
     * Authentication and Authorization
     *
     * Get Authentication and Authorization data (no secrets).
     *
     */
    public function AuthenticationAndAuthorization()
    {
        $authHandler = new \munkireport\lib\AuthHandler();
        $configured = $authHandler->authConfigured();
        // Keys only — getAuthMechanisms() values include bind passwords / SAML material.
        $mechKeys = array_keys($authHandler->getAuthMechanisms());
        $mechKeys = array_values(array_filter(array_map('strval', $mechKeys), function ($k) {
            return $k !== '';
        }));
        sort($mechKeys);
        $mechanisms = count($mechKeys) ? implode(', ', $mechKeys) : '—';
        $https = SslRequest();
        $authSecure = (bool) conf('auth_secure');
        $recaptchaPublic = conf('recaptchaloginpublickey');
        $recaptchaPrivate = conf('recaptchaloginprivatekey');
        $publicSet = is_string($recaptchaPublic) && $recaptchaPublic !== '';
        $privateSet = is_string($recaptchaPrivate) && $recaptchaPrivate !== '';

        $rows = array(
            array('i18n' => 'system.auth.configured', 'value' => $configured, 'level' => $configured ? '' : 'danger'),
            array('i18n' => 'system.auth.mechanisms', 'value' => $mechanisms, 'level' => count($mechKeys) ? '' : 'danger'),
            array('i18n' => 'system.auth.secure', 'value' => $authSecure ? 'on' : 'off', 'level' => $authSecure ? 'success' : 'warning'),
            array('i18n' => 'system.auth.https', 'value' => $https, 'level' => $https ? '' : 'warning'),
            array('i18n' => 'system.auth.recaptcha_public', 'value' => $publicSet ? 'set' : 'not_set', 'level' => $publicSet ? 'success' : 'default'),
            array('i18n' => 'system.auth.recaptcha_private', 'value' => $privateSet ? 'set' : 'not_set', 'level' => $privateSet ? 'success' : 'default'),
        );

        $auth = conf('auth');
        if (is_array($auth) && array_key_exists('network', $auth)) {
            $whitelist = array();
            if (is_array($auth['network']) && isset($auth['network']['whitelist_ipv4']) && is_array($auth['network']['whitelist_ipv4'])) {
                $whitelist = $auth['network']['whitelist_ipv4'];
            }
            // On/Off only — never list IPs.
            $networkOn = count($whitelist) > 0;
            $rows[] = array(
                'i18n' => 'system.auth.network',
                'value' => $networkOn ? 'on' : 'off',
                'level' => $networkOn ? 'success' : 'default',
            );
        }

        jsonView(array('rows' => $rows));
    }
    //===============================================================

    /**
     * php information
     *
     * Retrieve information about php
     *
     */
    public function phpInfo()
    {
        ob_start();
        // GENERAL + CREDITS + MODULES. Skip ENVIRONMENT / VARIABLES (secrets).
        phpinfo(11);
        $raw = ob_get_clean();
        $phpinfo = array('phpinfo' => array());

        // Remove credits
        $nocreds = preg_replace('#<h1>PHP Credits.*#s', '', $raw);
        // phpinfo wraps empty ini values as <i>no value</i>; strip markup before JSON.
        $phpinfoText = function ($html) {
            $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return trim(str_replace("\xc2\xa0", ' ', $text));
        };
        if (preg_match_all('#(?:<h2>(?:<a name=".*?">)?(.*?)(?:</a>)?</h2>)|(?:<tr(?: class=".*?")?><t[hd](?: class=".*?")?>(.*?)\s*</t[hd]>(?:<t[hd](?: class=".*?")?>(.*?)\s*</t[hd]>(?:<t[hd](?: class=".*?")?>(.*?)\s*</t[hd]>)?)?</tr>)#s', $nocreds, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                if (strlen($match[1])) {
                    $phpinfo[$phpinfoText($match[1])] = array();
                } elseif (isset($match[3])) {
                    $key = $phpinfoText($match[2]);
                    // Skip phpinfo table column headers (Directive / Local Value / Master Value).
                    if ($key === '' || strcasecmp($key, 'Directive') === 0) {
                        continue;
                    }
                    $local = $phpinfoText($match[3]);
                    $keys1 = array_keys($phpinfo);
                    if (isset($match[4])) {
                        $master = $phpinfoText($match[4]);
                        $phpinfo[end($keys1)][$key] = $local . ' (' . $master . ')';
                    } else {
                        $phpinfo[end($keys1)][$key] = str_replace(',', ', ', $local);
                    }
                } else {
                    $keys1 = array_keys($phpinfo);
                    $phpinfo[end($keys1)][] = $phpinfoText($match[2]);
                }
            }
        }

        // Drop sections that commonly include request headers, CSRF tokens, or env secrets.
        foreach (array('Apache Environment', 'Environment', 'PHP Variables') as $sensitiveSection) {
            unset($phpinfo[$sensitiveSection]);
        }

        // On some SAPIs the HTML parser mislabels Core/Configuration as this title.
        if (isset($phpinfo['HTTP Headers Information']) && is_array($phpinfo['HTTP Headers Information'])
            && isset($phpinfo['HTTP Headers Information']['memory_limit'])
            && ! isset($phpinfo['Core'])) {
            $phpinfo['Core'] = $phpinfo['HTTP Headers Information'];
            unset($phpinfo['HTTP Headers Information']);
        }

        // Curated checklist from PHP APIs — not the flaky phpinfo HTML parser.
        $phpinfo['_checklist'] = array(
            'version' => PHP_VERSION,
            'dom' => extension_loaded('dom'),
            'openssl' => extension_loaded('openssl'),
            'json' => extension_loaded('json'),
            'mbstring' => extension_loaded('mbstring'),
            'fileinfo' => extension_loaded('fileinfo'),
            'libxml' => extension_loaded('libxml'),
            'allow_url_fopen' => (bool) filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN),
            'pdo' => extension_loaded('pdo'),
            'pdodrivers' => implode(', ', \PDO::getAvailableDrivers()),
            'memory_limit' => (string) ini_get('memory_limit'),
            'max_execution_time' => (string) ini_get('max_execution_time'),
            'post_max_size' => (string) ini_get('post_max_size'),
            'upload_max_filesize' => (string) ini_get('upload_max_filesize'),
        );

        //echo '<pre>';print_r($phpinfo);return;
        view('json', array('msg' => $phpinfo));
    }
    //===============================================================
    //===============================================================
    //===============================================================

    //===============================================================

    /**
     * Whitelisted connection field for status display (never password/ssl/options).
     *
     * @param array  $conn
     * @param string $key
     * @return string
     */
    private function dbConnDisplay($conn, $key)
    {
        if (! isset($conn[$key]) || $conn[$key] === null || $conn[$key] === '') {
            return '—';
        }
        return (string) $conn[$key];
    }

    /**
     * undocumented function
     *
     * @return void
     * @author
     **/
    public function show($which = '')
    {
        switch ($which) {
            case 'status':
                $data['page'] = 'clients';
                $data['scripts'] = array();
                $view = 'system/status';
                break;
            case 'widget_gallery':
                $index = $this->galleryIndex();
                $total = 0;
                foreach ($index as $letterInfo) {
                    $total += (int) $letterInfo['count'];
                }
                $data['page'] = 'clients';
                $data['gallery_letters'] = $index;
                $data['gallery_total'] = $total;
                $view = 'system/widget_gallery';
                break;
            case 'database':
                $data['page'] = 'clients';
                $data['scripts'] = array("clients/client_list.js");
                $data['stylesheets'] = array('system/database.css');
                $view = 'system/database';
                break;
            case 'module_marketplace':
                $data['page'] = 'clients';
                $view = 'system/module_marketplace';
                break;
            default:
                $data = array('status_code' => 404);
                $view = 'error/client_error';
        }

        view($view, $data);
    }

    /**
     * Widget markup for one module under a gallery letter.
     *
     * @param string $letter A–Z, or "other" for module names that do not start with a letter
     * @param string $module Module directory name
     */
    public function gallery($letter = '', $module = '')
    {
        $key = strtoupper((string) $letter);
        if ($key === 'OTHER') {
            $key = '#';
        }
        if ($key !== '#' && ! preg_match('/^[A-Z]$/', $key)) {
            header('HTTP/1.1 404 Not Found');
            echo 'Unknown letter';
            return;
        }

        $module = (string) $module;
        if ($module === '' || ! preg_match('/^[a-z0-9_]+$/i', $module)) {
            header('HTTP/1.1 404 Not Found');
            echo 'Unknown module';
            return;
        }

        $groups = $this->galleryByLetter();
        if (! isset($groups[$key][$module])) {
            header('HTTP/1.1 404 Not Found');
            echo 'Unknown module';
            return;
        }

        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: private, max-age=300');
        header('X-Content-Type-Options: nosniff');

        $widgetRenderer = new Widgets(conf('widget'));
        $viewObj = new View();
        foreach ($groups[$key][$module] as $name => $item) {
            $obj = $item['widget_obj'];
            echo '<div class="row">';
            echo '<div class="col-lg-12"><h2>' . htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') . '</h2></div>';
            $widgetRenderer->view($viewObj, $name, $item);
            $file = htmlspecialchars((string) $obj->view, ENT_QUOTES, 'UTF-8');
            $ext = ($obj->type == 'yaml') ? '.yml' : '.php';
            echo '<div class="col-md-6"><table class="table table-striped">';
            echo '<tr><th data-i18n="widget.module"></th><td>';
            echo htmlspecialchars((string) $obj->module, ENT_QUOTES, 'UTF-8');
            if ($obj->active) {
                echo ' <span class="label label-success pull-right" data-i18n="active"></span>';
            } else {
                echo ' <span class="label label-danger pull-right" data-i18n="inactive"></span>';
            }
            echo '</td></tr>';
            echo '<tr><th data-i18n="widget.file_name"></th><td>' . $file . $ext . '</td></tr>';
            echo '<tr><th data-i18n="widget.path"></th><td>' . htmlspecialchars((string) $obj->widget_file, ENT_QUOTES, 'UTF-8') . '</td></tr>';
            echo '</table></div></div>';
        }
    }

    /**
     * Letter tabs with per-module widget counts for the gallery page.
     *
     * @return array letter => ['count' => int, 'modules' => [module => count]]
     */
    private function galleryIndex()
    {
        $index = array();
        foreach ($this->galleryByLetter() as $letter => $modules) {
            $moduleCounts = array();
            $letterCount = 0;
            foreach ($modules as $module => $items) {
                $count = count($items);
                $moduleCounts[$module] = $count;
                $letterCount += $count;
            }
            $index[$letter] = array(
                'count' => $letterCount,
                'modules' => $moduleCounts,
            );
        }
        return $index;
    }

    /**
     * Widgets grouped by first letter of module name, then by module.
     *
     * @return array letter => [module => [widgetName => ['widget_obj' => object]]]
     */
    private function galleryByLetter()
    {
        $byLetter = array();
        foreach (getMrModuleObj()->loadInfo(true)->getWidgets() as $widget) {
            $widgetName = str_replace('_widget', '', $widget->name);
            $moduleName = (string) $widget->module;
            $char = strtoupper(substr($moduleName, 0, 1));
            $letter = preg_match('/^[A-Z]$/', $char) ? $char : '#';
            if (! isset($byLetter[$letter])) {
                $byLetter[$letter] = array();
            }
            if (! isset($byLetter[$letter][$moduleName])) {
                $byLetter[$letter][$moduleName] = array();
            }
            $byLetter[$letter][$moduleName][$widgetName] = array(
                'widget_obj' => $widget,
            );
        }

        foreach ($byLetter as $letter => $modules) {
            foreach ($modules as $module => $items) {
                uasort($items, function ($a, $b) {
                    return strcasecmp($a['widget_obj']->name, $b['widget_obj']->name);
                });
                $modules[$module] = $items;
            }
            ksort($modules, SORT_NATURAL | SORT_FLAG_CASE);
            $byLetter[$letter] = $modules;
        }

        ksort($byLetter);
        if (isset($byLetter['#'])) {
            $other = $byLetter['#'];
            unset($byLetter['#']);
            $byLetter['#'] = $other;
        }

        return $byLetter;
    }
}
