<?php
/**
 * Notification Utility
 *
 * Builds and logs SMS/email notification messages for chamber events.
 */

require_once __DIR__ . '/database.php';

/**
 * Build an event notification message string.
 *
 * @param string $chamberName  Chamber name.
 * @param string $chamberId    Chamber ID.
 * @param string $datetime     Event date/time string.
 * @param string $eventDesc    Event description.
 * @param string $tempSet      Temperature set-point.
 * @param string $tempVal      Temperature actual value.
 * @param string $humSet       Humidity set-point (empty for temp-only chambers).
 * @param string $humVal       Humidity actual value (empty for temp-only chambers).
 * @param string $reportType   'T' for temperature-only, other for temp+humidity.
 * @param string $activeUser   Active user name.
 * @return string The formatted notification message.
 */
function buildEventMessage($chamberName, $chamberId, $datetime, $eventDesc, $tempSet, $tempVal, $humSet, $humVal, $reportType, $activeUser)
{
    if ($reportType === "T") {
        return "CH:" . $chamberName . "/ID:" . $chamberId . "/D&T:" . $datetime
             . "/E:" . $eventDesc . "/SV:" . $tempSet . " 0C/PV:" . $tempVal
             . " 0C/UserID:" . $activeUser;
    }
    return "CH:" . $chamberName . "/ID:" . $chamberId . "/D&T:" . $datetime
         . "/E:" . $eventDesc . "/TSV:" . $tempSet . " 0C/TPV:" . $tempVal
         . " 0C/RHSV:" . $humSet . "%RH/RHPV:" . $humVal . "%RH/UserID:" . $activeUser;
}

/**
 * Log a notification (SMS or Email) to the sms_email_log table.
 *
 * @param mysqli $db           Database connection.
 * @param string $chamberSeq   Chamber sequence ID.
 * @param string $username     Recipient username.
 * @param string $email        Recipient email.
 * @param string $mobile       Recipient mobile number.
 * @param string $message      Notification message text.
 * @param string $tempSet      Temperature set-point.
 * @param string $tempVal      Temperature actual value.
 * @param string $humSet       Humidity set-point.
 * @param string $humVal       Humidity actual value.
 * @param string $eventDesc    Event description.
 * @param string $eventDate    Event date for display.
 * @param string $activeUser   Active user name.
 * @param string $type         'sms' or 'email'.
 * @return bool True on success.
 */
function logNotification($db, $chamberSeq, $username, $email, $mobile, $message, $tempSet, $tempVal, $humSet, $humVal, $eventDesc, $eventDate, $activeUser, $type = 'sms')
{
    $smsStatus = ($type === 'sms') ? '1' : '';
    $emailStatus = ($type === 'email') ? '1' : '';
    $now = date('Y-m-d H:i:s');

    $sql = "INSERT INTO sms_email_log(chamber_seq, user_id, email_id, mobile_no, msg, temp_set, temp_prv, hum_set, hum_prv, event_dc, event_date, date_time, SMSstatus, EmailStatus, ActiveUser) "
         . "VALUES ('" . mysqli_real_escape_string($db, $chamberSeq) . "','" . mysqli_real_escape_string($db, $username) . "','" . mysqli_real_escape_string($db, $email) . "','" . mysqli_real_escape_string($db, $mobile) . "','" . mysqli_real_escape_string($db, $message) . "','" . mysqli_real_escape_string($db, $tempSet) . "','" . mysqli_real_escape_string($db, $tempVal) . "','" . mysqli_real_escape_string($db, $humSet) . "','" . mysqli_real_escape_string($db, $humVal) . "','" . mysqli_real_escape_string($db, $eventDesc) . "','" . mysqli_real_escape_string($db, $eventDate) . "','" . $now . "','" . $smsStatus . "','" . $emailStatus . "','" . mysqli_real_escape_string($db, $activeUser) . "')";

    return (bool)mysqli_query($db, $sql);
}
