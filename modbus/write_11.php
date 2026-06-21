<?php
session_start();

require_once __DIR__ . '/shared/database.php';
require_once __DIR__ . '/shared/timezone.php';
require_once __DIR__ . '/shared/modbus_helpers.php';
require_once __DIR__ . '/shared/set_datetime.php';

use ModbusTcpClient\Packet\ModbusFunction\WriteSingleRegisterRequest;
use ModbusTcpClient\Packet\ResponseFactory;

require __DIR__ . '/vendor/autoload.php';

$db = getDbConnection();

$chember_seq = $_GET['chember_seq'];
$select_ip = "select * from chamber_master where chamber_seq='" . mysqli_real_escape_string($db, $chember_seq) . "'";
$query_ip = mysqli_query($db, $select_ip);
$ip = mysqli_fetch_assoc($query_ip);
$ip_add = $ip['ip_address'];
$chember = $ip['chamber_seq'];
$unitId = 1;
$UserId = $_GET['userid'];

$connection = createModbusConnection($ip_add);

$type = $_GET['type'];

/* SV - Set Temperature/Humidity Values */
if ($type == 'sv') {
    $tem_set = $_GET['temp_set'] * 10;
    $hum_set = $_GET['hum_set'] * 10;

    // Write temperature set-point (register 381)
    writeSingleRegister($connection, 381, $tem_set, $unitId, true);

    // Write humidity set-point (register 382)
    writeSingleRegister($connection, 382, $hum_set, $unitId, true);

    // Write confirmation flag (register 179 = 1)
    writeSingleRegister($connection, 179, 1, $unitId, true);
}

/* PLC - Set Print Frequency */
if ($type == 'plc') {
    $ms_pf = $_GET['pf'];

    // Write print frequency value (register 380)
    writeSingleRegister($connection, 380, $ms_pf, $unitId, true);

    // Write confirmation flag (register 178 = 1)
    writeSingleRegister($connection, 178, 1, $unitId, true);
}

/* Set Date Time */
if ($type == 'set_date') {
    $SetDate = "select * from timezone where timezone_seq=1";
    $QuerySetDate = mysqli_query($db, $SetDate);
    $RowSetdate = mysqli_fetch_assoc($QuerySetDate);
    $StateSetTime = $RowSetdate['timezone'];
    date_default_timezone_set($StateSetTime);

    // Read old PLC date/time
    $oldDateTime = readPlcDateTime($connection, $unitId);

    // Write current system date/time to PLC
    writeDateTimeToPLC($connection, $unitId, true);

    // Log the datetime synchronization event
    $datetimeE = date('Y-m-d H:i:s');

    if ($oldDateTime === null) {
        $oldDateTime = '0-0-0 0:0:0';
    }

    $insertON = "insert into set_date_time_log (chamber_seq,Date_Time,user_id,set_date_time_seq,Set_Date_Time,action,old_date_time)value('" . mysqli_real_escape_string($db, $chember) . "','" . $datetimeE . "','" . mysqli_real_escape_string($db, $UserId) . "','1','" . $datetimeE . "','Synchronized','" . mysqli_real_escape_string($db, $oldDateTime) . "')";
    $insert_query = mysqli_query($db, $insertON);
    echo mysqli_error($db);
}

function mod_address($type)
{
    $db = getDbConnection();
    $select_add = "select modbusadress from app_parm where parm_desc='" . mysqli_real_escape_string($db, $type) . "'";
    $add_query = mysqli_query($db, $select_add);
    $add_fetch = mysqli_fetch_assoc($add_query);
    echo mysqli_error($db);
    $GLOBALS['startAddress'] = $add_fetch['modbusadress'];
    mysqli_close($db);
}
