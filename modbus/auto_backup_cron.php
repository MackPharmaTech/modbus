<?php
require_once __DIR__ . '/shared/database.php';
require_once __DIR__ . '/shared/timezone.php';

$db = getDbConnection();
set_time_limit(0);

$sleep_time = 50;

while (TRUE) {
    initTimezone($db);

    $SelectTime = "SELECT * FROM cronjob_response";
    $queryTime = mysqli_query($db, $SelectTime);
    $RowTime = mysqli_fetch_assoc($queryTime);
    $CronDateTime = date('Y-m-d H:i', strtotime($RowTime['response_time']));

    $SelectLog = "SELECT * FROM user_restoredb_log ORDER BY log_id DESC";
    $queryLog = mysqli_query($db, $SelectLog);
    $RowLog = mysqli_fetch_assoc($queryLog);
    $LogDateTime = date('Y-m-d H:i', strtotime($RowLog['log_time']));

    if ($LogDateTime != $CronDateTime) {
        $data = file_get_contents('http://localhost/daas4.1/index.php/admin/autobackup');
    }

    sleep($sleep_time);
}

mysqli_close($db);
?>
