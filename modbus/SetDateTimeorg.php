<?php
session_start();

require_once __DIR__ . '/shared/database.php';
require_once __DIR__ . '/shared/timezone.php';
require_once __DIR__ . '/shared/modbus_helpers.php';
require_once __DIR__ . '/shared/set_datetime.php';

$db = getDbConnection();
set_time_limit(0);

$sleep_time = 20;

require __DIR__ . '/vendor/autoload.php';

while (TRUE) {
    initTimezone($db);
    $TimeChange = date("H:i");

    if ($TimeChange == "23:55") {
        synchronizeDateTimeAllChambers($db);
    }

    sleep($sleep_time);
}
