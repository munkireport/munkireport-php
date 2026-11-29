<?php

return [
  /*
  |===============================================
  | reCaptcha Integration
  |===============================================
  |
  | Enable reCaptcha Support on the Authentication Form
  | Request API keys from https://www.google.com/recaptcha
  |
  */
  'recaptchaloginpublickey'  => env('RECAPTCHA_LOGIN_PUBLIC_KEY', ''),
  'recaptchaloginprivatekey' => env('RECAPTCHA_LOGIN_PRIVATE_KEY', ''),
  
  /*
  |===============================================
  | Force secure connection when authenticating
  |===============================================
  |
  | Set this value to TRUE to force https when logging in.
  | This is useful for sites that serve MR both via http and https
  |
  */
  'auth_secure' => env('AUTH_SECURE', false),


  /*
  |===============================================
  | Require auth for create local user
  |===============================================
  |
  | Leave FALSE for first-user bootstrap so auth/create_local_user
  | stays public. Set TRUE after local users exist so only admins
  | can generate password hashes.
  |
  */
  'create_local_user_require_auth' => env('AUTH_CREATE_LOCAL_USER_REQUIRE_AUTH', false),

];