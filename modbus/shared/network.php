<?php
/**
 * Network Connectivity Utility
 *
 * Provides a reusable function to check if a PLC/device IP
 * is reachable before attempting Modbus communication.
 */

/**
 * Check if a host is reachable via ping.
 *
 * Uses platform-appropriate ping command (Windows: ping -n 1 -w 3000).
 *
 * @param string $ip   The IP address to ping.
 * @param int    $timeout Timeout in milliseconds (default 3000).
 * @return bool True if the host is reachable, false otherwise.
 */
function isHostReachable($ip, $timeout = 3000)
{
    $ping_command = "ping -n 1 -w " . (int)$timeout . " " . escapeshellarg($ip);
    $ping_output = [];
    $ping_result = null;

    exec($ping_command, $ping_output, $ping_result);

    if ($ping_result !== 0) {
        return false;
    }

    $output_string = implode(" ", $ping_output);
    if (strpos($output_string, 'Destination host unreachable') !== false) {
        return false;
    }

    return true;
}
