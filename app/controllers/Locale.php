<?php

namespace munkireport\controller;

use \Controller, \View;

class Locale extends Controller
{
    private $modules;
    private $fallBackLang = 'en';
    private $langFilter = '/^[a-z]+$/';

    public function __construct()
    {
        // if (! $this->authorized()) {
        //     header('Content-Type: application/json;charset=utf-8');
        //     echo '{"error": "Not Authorized"}';
        //     exit;
        // }

        $this->modules = getMrModuleObj()->loadInfo();
    }

    /**
     * Get locale strings
     *
     * This function returns a JSON object containing 4 language objects and a messages object
     * The function just concatenates the various JSON files together instead of parsing
     * This is done for performance reasons.
     *
     * @param string $lang Locale definition, defaults to 'en'
     */
    public function get($lang = 'en', $load = 'enabled_modules_only')
    {
        // Check if we should load all modules' locales
        if($load == 'all_modules'){
            $this->modules = getMrModuleObj()->loadInfo(True);
        }
        
        $locales = array(
            'messages' => '{}',
            'fallback_main' => '{}',
            'fallback_module' => '{}',
            'lang_main' => '{}',
            'lang_module' => '{}',
        );

        // Load fallback language files
        $locales['fallback_main'] = file_get_contents(PUBLIC_ROOT.'assets/locales/'.$this->fallBackLang.'.json');
        $locales['fallback_module'] = $this->modules->getModuleLocales($this->fallBackLang);

        if ($lang == $this->fallBackLang) {
            $locales['messages'] = $this->encodeMessage(['info' => 'requested language is fallback language']);
        } elseif ( ! preg_match($this->langFilter, $lang)) {
            $locales['messages'] = $this->encodeMessage(['error' => 'requested language is not valid: ' . $lang]);
        } else {
            if (is_file(PUBLIC_ROOT.'assets/locales/'.$lang.'.json')) {
                $locales['lang_main'] = file_get_contents(PUBLIC_ROOT.'assets/locales/'.$lang.'.json');
            } else {
                $locales['messages'] = $this->encodeMessage(['error' => 'Could not load main locale for: ' . $lang]);
            }
            $locales['lang_module'] = $this->modules->getModuleLocales($lang);
        }

        $body = "{\n";
        foreach ($locales as $key => $content) {
            $body .= sprintf('"%s": %s%s', $key, $content, $key != 'lang_module' ? ",\n" : '');
        }
        $body .= "}\n";

        $etag = '"' . md5($body) . '"';
        $ifNoneMatch = isset($_SERVER['HTTP_IF_NONE_MATCH']) ? trim($_SERVER['HTTP_IF_NONE_MATCH']) : '';

        // private: browser may reuse; shared caches (Cloudflare) must not.
        // max-age skips the round-trip on later pages; ?v=localeCacheRev busts on deploy.
        header('Cache-Control: private, max-age=604800');
        header('ETag: ' . $etag);
        header_remove('Pragma');
        header_remove('Expires');

        if ($ifNoneMatch === $etag) {
            http_response_code(304);
            return;
        }

        header('Content-Type: application/json;charset=utf-8');
        echo $body;
    }

    /**
     * Encode a messages object for the locale JSON document.
     * Falls back to a static error if json_encode fails (e.g. invalid UTF-8).
     *
     * @param array $payload
     * @return string
     */
    private function encodeMessage(array $payload)
    {
        $json = json_encode($payload);
        if ($json === false) {
            return '{"error":"invalid language request"}';
        }
        return $json;
    }
}
