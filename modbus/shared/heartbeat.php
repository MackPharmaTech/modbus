<?php
/**
 * Heartbeat / Response Utility
 *
 * Updates the cronjob response timestamp so the system knows
 * the Modbus polling loop is still running.
 */

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/timezone.php';

/**
 * Update the cronjob heartbeat timestamp.
 *
 * @param mysqli|null $db           Existing DB connection (creates one if null).
 * @param int         $cronjobValue Cronjob identifier (default 3).
 * @return void
 */
function updateHeartbeat($db = null, $cronjobValue = 3)
{
    $ownConnection = false;
    if ($db === null) {
        $db = getDbConnection();
        $ownConnection = true;
    }

    initTimezone($db);
    $date = date("Y-m-d H:i:s");
    $sql = "UPDATE cronjob_response SET response_time='" . mysqli_real_escape_string($db, $date) . "' WHERE cronjob_value='" . (int)$cronjobValue . "'";
    mysqli_query($db, $sql);

    if ($ownConnection) {
        mysqli_close($db);
    }
}
