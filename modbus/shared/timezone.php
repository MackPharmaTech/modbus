<?php
/**
 * Timezone Utility
 *
 * Loads the application timezone from the database and sets it
 * as the default timezone for all date/time operations.
 */

require_once __DIR__ . '/database.php';

/**
 * Load the timezone from the `timezone` table and apply it.
 *
 * @param mysqli|null $db Existing connection (optional; creates one if null).
 * @return string The timezone string that was set.
 */
function initTimezone($db = null)
{
    $ownConnection = false;
    if ($db === null) {
        $db = getDbConnection();
        $ownConnection = true;
    }

    $query = mysqli_query($db, "SELECT timezone FROM timezone LIMIT 1");
    $row = mysqli_fetch_assoc($query);
    $tz = $row['timezone'] ?? 'UTC';
    date_default_timezone_set($tz);

    if ($ownConnection) {
        mysqli_close($db);
    }

    return $tz;
}
