<?php

/**
 * Proxy / SSO auth via a server environment variable (default REMOTE_USER).
 *
 * Use ENV as the sole AUTH_METHODS entry, behind a trusted reverse proxy that
 * sets that variable. Do not combine ENV with LOCAL, LDAP, AD, SAML, or NOAUTH
 * — AuthEnv refuses to succeed when another login mechanism is also loaded
 * (so a client-controlled REMOTE_USER cannot bypass password/MFA auth).
 */
return [
    'env_user_var'            => 'REMOTE_USER',
];
