<?php
return [
  'emit_code'     => env('SSO_EMIT_CODE', true),
  'allowed_hosts' => array_filter(array_map('trim', explode(',', env('SSO_ALLOWED_HOSTS', '')))),
  'client_id'     => env('SSO_CLIENT_ID', ''),
  'client_secret' => env('SSO_CLIENT_SECRET', ''),
];