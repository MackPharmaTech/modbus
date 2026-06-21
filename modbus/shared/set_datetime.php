<?php
/**
 * Set Date/Time Utility
 *
 * Synchronizes the system date/time to PLC chambers and logs the event.
 * This logic was duplicated in SetDateTime.php, SetDateTimeorg.php,
 * write_11.php, and Modbus_Final.php.
 */

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/timezone.php';
require_once __DIR__ . '/modbus_helpers.php';

use ModbusTcpClient\Packet\ModbusFunction\ReadHoldingRegistersRequest;
use ModbusTcpClient\Packet\ModbusFunction\WriteSingleRegisterRequest;
use ModbusTcpClient\Packet\ResponseFactory;

/**
 * Read the current date/time from a PLC (registers 462-467).
 *
 * @param \ModbusTcpClient\Network\BinaryStreamConnection $connection
 * @param int $unitId
 * @return string|null Raw date string "D-M-Y H:i:s" or null on failure.
 */
function readPlcDateTime($connection, $unitId = 1)
{
    $result = readMultipleRegisters($connection, 462, 6, $unitId);
    if ($result === null) {
        return null;
    }
    return $result[464] . '-' . $result[463] . '-' . $result[462]
         . ' ' . $result[465] . ':' . $result[466] . ':' . $result[467];
}

/**
 * Write the current system date/time to PLC registers (456-461)
 * and trigger the date-set confirmation register (247 = 1).
 *
 * @param \ModbusTcpClient\Network\BinaryStreamConnection $connection
 * @param int  $unitId  Slave/unit ID (default 1).
 * @param bool $verbose Whether to echo debug output.
 * @return bool True if all writes succeeded.
 */
function writeDateTimeToPLC($connection, $unitId = 1, $verbose = false)
{
    $startAddress = 456;
    $values = [
        date("Y"),
        date("m"),
        date("d"),
        date("H"),
        date("i"),
        date("s"),
    ];

    $success = true;
    for ($k = 0; $k <= 5; $k++) {
        if (!writeSingleRegister($connection, $startAddress + $k, $values[$k], $unitId, $verbose)) {
            $success = false;
        }
    }

    // Trigger date-set confirmation
    if (!writeSingleRegister($connection, 247, 1, $unitId, $verbose)) {
        $success = false;
    }

    return $success;
}

/**
 * Synchronize date/time to all active chambers and log the event.
 *
 * @param mysqli|null $db Existing DB connection (creates one if null).
 * @return void
 */
function synchronizeDateTimeAllChambers($db = null)
{
    $ownConnection = false;
    if ($db === null) {
        $db = getDbConnection();
        $ownConnection = true;
    }

    $unitId = 1;

    initTimezone($db);

    $select_ip = "SELECT * FROM chamber_master WHERE active_flg='1'";
    $query_ip = mysqli_query($db, $select_ip);

    while ($row = mysqli_fetch_assoc($query_ip)) {
        $ip_add = $row['ip_address'];
        $chember = $row['chamber_seq'];

        $connection = createModbusConnection($ip_add);

        // Read old PLC date/time
        $oldDateTime = readPlcDateTime($connection, $unitId);

        // Write current system date/time
        writeDateTimeToPLC($connection, $unitId, false);

        // Log the synchronization event (avoid duplicates per day)
        $currentDatetime = date("Y-m-d H:i:s");
        $currentDate = date("Y-m-d");

        $selectAutoTime = "SELECT * FROM fired_event_log WHERE chamber_seq='" . mysqli_real_escape_string($db, $chember) . "' AND event_date_time LIKE '" . $currentDate . "%' AND event_cd='333' ORDER BY fired_event_log_Seq DESC LIMIT 1";
        $rowQueryAT = mysqli_query($db, $selectAutoTime);
        $rowAuT = mysqli_num_rows($rowQueryAT);

        if ($rowAuT == 0) {
            $insertEvent = "INSERT INTO fired_event_log(chamber_seq, event_date_time, fired_event_type, event_cd, reason_description) VALUES ('" . mysqli_real_escape_string($db, $chember) . "','" . $currentDatetime . "','E','333','Auto Date/Time Synchronize')";
            mysqli_query($db, $insertEvent);
        }
    }

    if ($ownConnection) {
        mysqli_close($db);
    }
}
