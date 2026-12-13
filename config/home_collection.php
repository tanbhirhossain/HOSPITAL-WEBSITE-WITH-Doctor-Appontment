<?php

/*
|--------------------------------------------------------------------------
| Home sample collection
|--------------------------------------------------------------------------
|
| Where a new request is announced. Both the email list and the SMS number
| come from the environment so the front desk can be changed without a
| deployment. Leave the SMS number empty to run email only.
|
| The SMS transport is pluggable: set `gateway` to 'log' (default) and the
| message is written to the log instead of being sent, which is what
| happens on a fresh install with no gateway credentials.
|
*/

return [

    // Who is told when a patient submits the form.
    'notify_emails' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('HOME_COLLECTION_NOTIFY_EMAILS', 'info@amzhospitalbd.com'))
    ))),

    // Optional internal mobile number, digits only is fine.
    'notify_sms' => env('HOME_COLLECTION_NOTIFY_SMS'),

    // Shown in the confirmation message the patient receives.
    'hotline' => env('HOME_COLLECTION_HOTLINE', '10699'),

    /*
     * SMS gateway. 'log' writes to the log and marks the notification as
     * not delivered, which is the honest outcome when nothing is wired up.
     * Swap in a real driver (sslwireless, bulksms, twilio) here.
     */
    'sms' => [
        // 'log' writes to the log and reports nothing delivered. 'http'
        // posts to one of the endpoints below.
        'gateway' => env('SMS_GATEWAY', 'log'),
        'api_key' => env('SMS_API_KEY'),
        'sender_id' => env('SMS_SENDER_ID', 'AMZHospital'),

        /*
         * Provider endpoints. All three Bangladeshi providers take the same
         * form POST, so adding one is a config line, not a code change.
         */
        'endpoints' => [
            'http' => env('SMS_ENDPOINT'),
            'sslwireless' => env('SMS_ENDPOINT_SSLWIRELESS'),
            'bulksmsbd' => env('SMS_ENDPOINT_BULKSMSBD'),
        ],
    ],

    // How far ahead a patient may book. Same day is allowed.
    'max_days_ahead' => (int) env('HOME_COLLECTION_MAX_DAYS', 30),
];
