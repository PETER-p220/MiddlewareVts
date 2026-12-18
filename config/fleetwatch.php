<?php

return [

    /*
    | TCP listener the trackers connect to (Teltonika Codec 8 / 8E).
    | Point the device's "Server" setting (GPRS tab) at this host:port.
    */
    'listen_host' => env('TRACKER_HOST', '0.0.0.0'),
    'listen_port' => (int) env('TRACKER_PORT', 5027),

    // Close a connection that has been silent this long (seconds).
    'idle_timeout' => (int) env('TRACKER_IDLE_TIMEOUT', 900),

    // false = IMEIs that are not registered in the dashboard are rejected and alerted.
    'auto_register' => (bool) env('TRACKER_AUTO_REGISTER', false),

    // A device with no data for this long is "offline" and an alert is raised.
    'offline_after_minutes' => (int) env('OFFLINE_AFTER_MINUTES', 10),

    // Default overspeed limit (km/h). Can be overridden per device in the dashboard.
    'overspeed_kmh' => (int) env('OVERSPEED_KMH', 80),

    // Same alert type for the same device is not repeated within this window (minutes).
    'alert_cooldown_minutes' => (int) env('ALERT_COOLDOWN_MINUTES', 10),

    /*
    | Configuration probe. The server sends these Codec 12 (GPRS) commands to
    | every connected device and compares the answers with the approved baseline.
    | Separate commands with "|".
    |
    | getparam IDs: check the FMB130 parameter list on wiki.teltonika-gps.com
    | and add the IDs of everything you want watched (server domain/port/
    | protocol, APN, ...).
    */
    'probe_commands' => array_values(array_filter(array_map(
        'trim',
        explode('|', (string) env('PROBE_COMMANDS', 'getver|getparam 2001;2004;2005;2006'))
    ))),
    'probe_interval_minutes' => (int) env('PROBE_INTERVAL_MINUTES', 60),

    /*
    | AVL I/O element IDs (Teltonika FMB130 defaults). Change if you
    | mapped different IDs in Configurator.
    */
    'io' => [
        'ignition' => 239,
        'external_voltage' => 66,   // mV
        'battery_voltage' => 67,    // mV
        'unplug' => 252,            // 1 = unplug event
        'gnss_jamming' => 318,      // >0 = jamming
        'overspeed' => 255,         // value = speed in km/h
    ],

    // External voltage (mV) below this is treated as "vehicle power cut".
    'min_external_voltage_mv' => (int) env('MIN_EXTERNAL_VOLTAGE_MV', 3000),

    // Optional push notifications.
    'telegram' => [
        'token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
    ],

    // Dashboard login (HTTP Basic). Required when APP_ENV is not "local".
    'dashboard' => [
        'user' => env('DASHBOARD_USER', 'admin'),
        'password' => env('DASHBOARD_PASSWORD'),
    ],
];
