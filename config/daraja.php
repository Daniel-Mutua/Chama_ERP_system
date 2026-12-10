<?php

declare(strict_types=1);

$envOrDefault = static function (string $key, string $default = ''): string {
    $value = trim((string) env($key, ''));

    return $value !== '' ? $value : $default;
};

$appBaseUrl = resolved_app_url((string) env('APP_URL', ''));
$callbackBaseUrl = resolved_base_url($envOrDefault('DARAJA_CALLBACK_BASE_URL', ''), $appBaseUrl);
$sandboxAllowedPhones = array_values(array_filter(
    array_map('trim', explode(',', $envOrDefault('DARAJA_SANDBOX_ALLOWED_PHONES', ''))),
    static fn (string $value): bool => $value !== ''
));

return [
    'enabled' => filter_var($envOrDefault('DARAJA_ENABLED', 'false'), FILTER_VALIDATE_BOOL),
    'environment' => $envOrDefault('DARAJA_ENV', 'sandbox'),
    'collection_mode' => $envOrDefault('DARAJA_COLLECTION_MODE', 'paybill'),
    'consumer_key' => $envOrDefault('DARAJA_CONSUMER_KEY'),
    'consumer_secret' => $envOrDefault('DARAJA_CONSUMER_SECRET'),
    'shortcode' => $envOrDefault('DARAJA_SHORTCODE'),
    'passkey' => $envOrDefault('DARAJA_PASSKEY'),
    'stk_transaction_type' => $envOrDefault('DARAJA_STK_TRANSACTION_TYPE'),
    'initiator_name' => $envOrDefault('DARAJA_INITIATOR_NAME'),
    'initiator_password' => $envOrDefault('DARAJA_INITIATOR_PASSWORD'),
    'security_credential' => $envOrDefault('DARAJA_SECURITY_CREDENTIAL'),
    'cert_path' => $envOrDefault('DARAJA_CERT_PATH'),
    'command_id' => $envOrDefault('DARAJA_COMMAND_ID', 'BusinessPayment'),
    'c2b_response_type' => $envOrDefault('DARAJA_C2B_RESPONSE_TYPE', 'Completed'),
    'sandbox_strict_phone_lock' => filter_var($envOrDefault('DARAJA_SANDBOX_STRICT_PHONE_LOCK', 'true'), FILTER_VALIDATE_BOOL),
    'sandbox_allowed_phones' => $sandboxAllowedPhones,
    'callback_base_url' => rtrim($callbackBaseUrl, '/'),
    'stk_callback_url' => $envOrDefault('DARAJA_STK_CALLBACK_URL', rtrim($callbackBaseUrl, '/') . '/api/daraja/callbacks/stk'),
    'c2b_confirmation_url' => $envOrDefault('DARAJA_C2B_CONFIRMATION_URL', rtrim($callbackBaseUrl, '/') . '/api/daraja/callbacks/c2b/confirmation'),
    'c2b_validation_url' => $envOrDefault('DARAJA_C2B_VALIDATION_URL', rtrim($callbackBaseUrl, '/') . '/api/daraja/callbacks/c2b/validation'),
    'result_url' => $envOrDefault('DARAJA_RESULT_URL', rtrim($callbackBaseUrl, '/') . '/api/daraja/callbacks/result'),
    'timeout_url' => $envOrDefault('DARAJA_TIMEOUT_URL', rtrim($callbackBaseUrl, '/') . '/api/daraja/callbacks/timeout'),
    'b2c_result_url' => $envOrDefault('DARAJA_B2C_RESULT_URL', rtrim($callbackBaseUrl, '/') . '/api/daraja/callbacks/b2c/result'),
    'b2c_timeout_url' => $envOrDefault('DARAJA_B2C_TIMEOUT_URL', rtrim($callbackBaseUrl, '/') . '/api/daraja/callbacks/b2c/timeout'),
    'transaction_status_result_url' => $envOrDefault('DARAJA_TRANSACTION_STATUS_RESULT_URL', rtrim($callbackBaseUrl, '/') . '/api/daraja/callbacks/transaction-status/result'),
    'transaction_status_timeout_url' => $envOrDefault('DARAJA_TRANSACTION_STATUS_TIMEOUT_URL', rtrim($callbackBaseUrl, '/') . '/api/daraja/callbacks/transaction-status/timeout'),
    'reversal_result_url' => $envOrDefault('DARAJA_REVERSAL_RESULT_URL', rtrim($callbackBaseUrl, '/') . '/api/daraja/callbacks/reversal/result'),
    'reversal_timeout_url' => $envOrDefault('DARAJA_REVERSAL_TIMEOUT_URL', rtrim($callbackBaseUrl, '/') . '/api/daraja/callbacks/reversal/timeout'),
    'account_balance_result_url' => $envOrDefault('DARAJA_ACCOUNT_BALANCE_RESULT_URL', rtrim($callbackBaseUrl, '/') . '/api/daraja/callbacks/account-balance/result'),
    'account_balance_timeout_url' => $envOrDefault('DARAJA_ACCOUNT_BALANCE_TIMEOUT_URL', rtrim($callbackBaseUrl, '/') . '/api/daraja/callbacks/account-balance/timeout'),
];
