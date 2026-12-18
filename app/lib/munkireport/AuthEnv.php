<?php

namespace munkireport\lib;

class AuthEnv extends AbstractAuth
{
    private $config;
    private $authStatus = 'not_found';
    private $user = '';

    public function __construct($config)
    {
        $this->config = $config;
    }

    public function login($login, $password)
    {
        // ENV must be the only login mechanism. Combined with LOCAL/LDAP/AD/SAML
        // (or NOAUTH), a client-set REMOTE_USER could win before password auth.
        // Status stays not_found so AuthHandler can try the next mechanism.
        if ($this->envCombinedWithOtherMethods()) {
            error_log('mr auth: ENV skipped — AUTH_METHODS must list ENV alone');
            $this->authStatus = 'not_found';
            $this->user = '';
            return false;
        }

        $user = $this->readEnvUser();
        if ($user === '') {
            // No proxy identity — do not succeed.
            $this->authStatus = 'not_found';
            $this->user = '';
            return false;
        }

        $this->user = $user;
        $this->authStatus = 'success';
        return true;
    }

    /**
     * True when another password/SSO (or NOAUTH) mechanism is also loaded.
     */
    private function envCombinedWithOtherMethods()
    {
        $auth = conf('auth');
        if (! is_array($auth)) {
            return false;
        }

        foreach (['auth_local', 'auth_ldap', 'auth_AD', 'auth_saml', 'auth_noauth'] as $key) {
            if (! empty($auth[$key]) && is_array($auth[$key])) {
                return true;
            }
        }

        return false;
    }

    public function getAuthMechanism()
    {
        return 'env';
    }

    public function getAuthStatus()
    {
        return $this->authStatus;
    }

    public function getUser()
    {
        return $this->user !== '' ? $this->user : $this->readEnvUser();
    }

    public function getGroups()
    {
        return [];
    }

    /**
     * Prefer $_SERVER (typical under Apache/FPM) then getenv().
     */
    private function readEnvUser()
    {
        $var = $this->config['env_user_var'] ?? 'REMOTE_USER';
        if (! is_string($var) || $var === '') {
            return '';
        }

        if (isset($_SERVER[$var]) && is_scalar($_SERVER[$var])) {
            $value = trim((string) $_SERVER[$var]);
            if ($value !== '') {
                return $value;
            }
        }

        $fromEnv = getenv($var);
        if ($fromEnv === false) {
            return '';
        }

        return trim((string) $fromEnv);
    }
}
