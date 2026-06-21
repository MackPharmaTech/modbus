<?php 
date_default_timezone_set("Asia/Calcutta");
session_start();
 $CurrentDT=date('Y-m-d H:i:s');
include('server.php'); 
$SelectTime="select * from datetimetb";
$TimeQuery=mysqli_query($db,$SelectTime);
$RowDateTime=mysqli_fetch_assoc($TimeQuery);
$DT=$RowDateTime['rundatetime']; 
$timeFirst  = strtotime($CurrentDT); 
$timeSecond = strtotime($DT); 
$differenceInSeconds =$timeFirst- $timeSecond ;

if($differenceInSeconds>900)
{
	echo 'true';
}
else
{
	echo 'false';
}



?>