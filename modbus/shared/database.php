<?php
/**
 * Database Connection Utility
 *
 * Provides a single function to obtain a mysqli connection,
 * eliminating scattered hardcoded connection strings.
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'Password@123');
define('DB_NAME', 'moresseh_daas');

/**
 * Get a mysqli database connection.
 *
 * @return mysqli
 */
function getDbConnection()
{
    $db = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if (!$db) {
        die('Database connection failed: ' . mysqli_connect_error());
    }
    return $db;
}
