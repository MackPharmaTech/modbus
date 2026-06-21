<?php
session_start();

$db=mysqli_connect('localhost','root','Password@123','moresseh_daas');

set_time_limit(0);

/* Iteration interval in seconds */
$sleep_time = 20;

use ModbusTcpClient\Network\BinaryStreamConnection;
use ModbusTcpClient\Packet\ModbusFunction\ReadCoilsRequest;
use ModbusTcpClient\Packet\ModbusFunction\ReadCoilsResponse;
use ModbusTcpClient\Packet\ModbusFunction\ReadHoldingRegistersRequest;
use ModbusTcpClient\Packet\ModbusFunction\ReadHoldingRegistersResponse;
use ModbusTcpClient\Packet\ModbusFunction\WriteSingleRegisterRequest;
use ModbusTcpClient\Packet\ModbusFunction\WriteSingleRegisterResponse;
use ModbusTcpClient\Packet\ModbusFunction\WriteMultipleCoilsRequest;
use ModbusTcpClient\Packet\ModbusFunction\WriteMultipleCoilsResponse;
use ModbusTcpClient\Packet\ResponseFactory;
use ModbusTcpClient\Utils\Endian;
require __DIR__ . '/vendor/autoload.php';
while(TRUE)
{
	$type='set_date';	
	$select_ip="select * from chamber_master where active_flg='1'";
	$query_ip=mysqli_query($db,$select_ip);
	$unitId = 1;
	
	$SelectTime="select * from  timezone";
	$Timequery=mysqli_query($db,$SelectTime);
	$RowTime=mysqli_fetch_assoc($Timequery);
	
	date_default_timezone_set($RowTime['timezone']);
	$TimeChange=date("H:i");
	
	if($TimeChange=="23:55")
	{
		while($ip=mysqli_fetch_assoc($query_ip))
		{	
			$ip_add=$ip['ip_address']; 
			$chember=$ip['chamber_seq'];
			$connection = BinaryStreamConnection::getBuilder()
			->setPort(502)
			->setHost($ip_add)
			->build();
			
			/*SV start*/
			global $startAddress;
			
			$packet = new ReadHoldingRegistersRequest(462, 6, $unitId);
			$result3 = [];
			try {
					$binaryData = $connection->connect()->sendAndReceive($packet);
					$log[] = 'Binary received (in hex):   ' . unpack('H*', $binaryData)[1];
					$response = ResponseFactory::parseResponseOrThrow($binaryData)->withStartAddress(462);
					foreach ($response as $address => $word) {
					$doubleWord = isset($response[$address + 1]) ? $response->getDoubleWordAt($address) : null;
					$result3[$address] = $word->getInt16();
				}
				} catch (Exception $exception) {
					$result3 = null;
					
				} finally {
				   // $connection->close();
				}
				
				//if($result3[464]!='')
				//{
				  $old=$result3[464].'-'.$result3[463].'-'.$result3[462].' '.$result3[465].':'.$result3[466].':'.$result3[467];
			// $old=date('d-m-Y H:i:s',strtotime($current_date_cd));
			
			/*Set_Date_Time*/
			$value=[];
			
			$startAddress=456;
			$value[]=date("Y");
			$value[]=date("m");
			$value[]=date("d");
			$value[]=date("H");
			$value[]=date("i");
			$value[]=date("s");
			
			for($k=0;$k<=5;$k++)
			{
				$packet = new WriteSingleRegisterRequest($startAddress, $value[$k]);
				echo 'Packet to be sent (in hex): ' . $packet->toHex() . PHP_EOL;

				try {
					$binaryData = $connection->connect()
						->sendAndReceive($packet);
					echo 'Binary received (in hex):   ' . unpack('H*', $binaryData)[1] . PHP_EOL;

				
					$response = ResponseFactory::parseResponseOrThrow($binaryData);
					echo 'Parsed packet (in hex):     ' . $response->toHex() . PHP_EOL;
					echo 'Register value parsed from packet:' . PHP_EOL;
					print_r($response->getWord()->getInt16());

				} catch (Exception $exception) {
					echo 'An exception occurred' . PHP_EOL;
					echo $exception->getMessage() . PHP_EOL;
					echo $exception->getTraceAsString() . PHP_EOL;
				} finally {
				   //$connection->close();
				}
				$startAddress++;
			}
			$packet = new WriteSingleRegisterRequest(247, 1);
			echo 'Packet to be sent (in hex): ' . $packet->toHex() . PHP_EOL;
			try {
				$binaryData = $connection->connect()
					->sendAndReceive($packet);
				echo 'Binary received (in hex):   ' . unpack('H*', $binaryData)[1] . PHP_EOL;

				
				$response = ResponseFactory::parseResponseOrThrow($binaryData);
				echo 'Parsed packet (in hex):     ' . $response->toHex() . PHP_EOL;
				echo 'Register value parsed from packet:' . PHP_EOL;
				print_r($response->getWord()->getInt16());

			} catch (Exception $exception) {
				echo 'An exception occurred' . PHP_EOL;
				echo $exception->getMessage() . PHP_EOL;
				echo $exception->getTraceAsString() . PHP_EOL;
			} finally {
			   //$connection->close();
			}
			$CurrentDatetime=date("Y-m-d H:i:s");
			$CurrentDate=date("Y-m-d");
			
			$RowAuT=0; 
			  echo $SelectAutoTime="select * from fired_event_log where chamber_seq='".$chember."' and event_date_time like '".$CurrentDate."%' and event_cd='333' order by fired_event_log_Seq DESC limit 1";
				$RowQueryAT=mysqli_query($db,$SelectAutoTime);
				 $RowAuT=mysqli_num_rows($RowQueryAT); 
				if($RowAuT==0)
				{
					echo $InserEvent="insert into fired_event_log(chamber_seq,event_date_time,fired_event_type,event_cd,reason_description)values('".$chember."','".$CurrentDatetime."','E','333','Auto Date/Time Synchronize')";	
					$QueryInsert=mysqli_query($db,$InserEvent); 
					echo mysqli_error($db);
					
				}
			}
		}
		$RowAuT=0;
		$chember=0;
	
sleep($sleep_time);	

}