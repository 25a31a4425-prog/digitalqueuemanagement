<?php
declare(strict_types=1);

/**
 * Optional WhatsApp Business Cloud API configuration.
 * Set environment variables on the server rather than committing real tokens.
 */
return [
    'enabled' => filter_var(getenv('WA_CLOUD_ENABLED') ?: 'false', FILTER_VALIDATE_BOOLEAN),
    'phone_number_id' => getenv('WA_PHONE_NUMBER_ID') ?: '',
    'access_token' => getenv('WA_ACCESS_TOKEN') ?: '',
    'api_version' => getenv('WA_API_VERSION') ?: 'v21.0',
];
