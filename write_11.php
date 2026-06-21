<?php
session_start();
$db=mysqli_connect('localhost','root','Password@123','moresseh_daas');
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
$chember_seq=$_GET['chember_seq'];	
$select_ip="select * from chamber_master where chamber_seq='".$chember_seq."'";
$query_ip=mysqli_query($db,$select_ip);
$ip=mysqli_fetch_assoc($query_ip);
$ip_add=$ip['ip_address']; 
$chember=$ip['chamber_seq'];
$unitId = 1;	
$UserId=$_GET['userid'];	
$connection = BinaryStreamConnection::getBuilder()
    ->setPort(502)
    ->setHost($ip_add)
    ->build();
	$type=$_GET['type'];
	/*SV start*/
	global $startAddress;
	
	if($type=='sv')
	{
		
	$tem_set=$_GET['temp_set'] * 10; 
		$hum_set=$_GET['hum_set'] * 10;

				/*Temp_value*/
				
				//$startAddress = 381;
				$value = $tem_set; // 0x0102
				
				 
				$packet = new WriteSingleRegisterRequest(381, $value);
				echo 'Packet to be sent (in hex): ' . $packet->toHex() . PHP_EOL;

				try {
					$binaryData = $connection->connect()
						->sendAndReceive($packet);
					echo 'Binary received (in hex):   ' . unpack('H*', $binaryData)[1] . PHP_EOL;

					/* @var $response WriteSingleRegisterResponse */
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
				/*Temmp_END*/

				
				
				//$startAddress = 382;
				$value = $hum_set; // 0x0102
				$packet = new WriteSingleRegisterRequest(382, $value);
				echo 'Packet to be sent (in hex): ' . $packet->toHex() . PHP_EOL;

				try {
					$binaryData = $connection->connect()
						->sendAndReceive($packet);
					echo 'Binary received (in hex):   ' . unpack('H*', $binaryData)[1] . PHP_EOL;

					/* @var $response WriteSingleRegisterResponse */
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
				/* Write count 1*/
				
				//$startAddress = 179;
				$value = 1; // 0x0102
				 
				$packet = new WriteSingleRegisterRequest(179, $value);
				echo 'Packet to be sent (in hex): ' . $packet->toHex() . PHP_EOL;

				try {
					$binaryData = $connection->connect()
						->sendAndReceive($packet);
					echo 'Binary received (in hex):   ' . unpack('H*', $binaryData)[1] . PHP_EOL;

					/* @var $response WriteSingleRegisterResponse */
					$response = ResponseFactory::parseResponseOrThrow($binaryData);
					echo 'Parsed packet (in hex):     ' . $response->toHex() . PHP_EOL;
					echo 'Register value parsed from packet:' . PHP_EOL;
					print_r($response->getWord()->getInt16());

				} catch (Exception $exception) {
					echo 'An exception occurred' . PHP_EOL;
					echo $exception->getMessage() . PHP_EOL;
					echo $exception->getTraceAsString() . PHP_EOL;
				} finally {
				   $connection->close();
				}
					/*Write End*/
	}

/*SV End*/
/*Frequency*/
/*End Frequency*/

// PLC check for write
if($type=='plc')
	{
		//echo "Hello";
		
		$ms_pf=$_GET['pf'];

				/*Temp_value*/
				
				
				$value = $ms_pf; // 0x0102
				
				 //$startAddress=380;
				$packet = new WriteSingleRegisterRequest(380, $value);
				echo 'Packet to be sent (in hex): ' . $packet->toHex() . PHP_EOL;

				try {
					$binaryData = $connection->connect()
						->sendAndReceive($packet);
					echo 'Binary received (in hex):   ' . unpack('H*', $binaryData)[1] . PHP_EOL;

					/* @var $response WriteSingleRegisterResponse */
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
				/*Temmp_END*/

				/* Write count 1*/
				
				//$startAddress = 178;
				$value = 1; // 0x0102
				$packet = new WriteSingleRegisterRequest(178, $value);
					echo 'Packet to be sent (in hex): ' . $packet->toHex() . PHP_EOL;

					try {
						$binaryData = $connection->connect()
							->sendAndReceive($packet);
						echo 'Binary received (in hex):   ' . unpack('H*', $binaryData)[1] . PHP_EOL;

						/* @var $response WriteSingleRegisterResponse */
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
					
				
					/*Write End*/
	}
// PLC check for write
//PLC code ends
/*Set Date Time*/
if($type=='set_date')
	{
		$SetDate="select * from timezone where timezone_seq=1";
		$QuerySetDate=mysqli_query($db,$SetDate);
		$RowSetdate=mysqli_fetch_assoc($QuerySetDate);
		$StateSetTime= $RowSetdate['timezone']; 
		date_default_timezone_set($StateSetTime); 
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
				error_log('Modbus read error [IP:' . ($ip_add ?? 'unknown') . ']: ' . $exception->getMessage());
				$result3 = null;
				
			} finally {
			   // $connection->close();
			}
			
			//$current_date_cd=$result3[462].'-'.$result3[463].'-'.$result3[464].' '.$result3[465].':'.$result3[466].':'.$result3[467];
			  $old=$result3[464].'-'.$result3[463].'-'.$result3[462].' '.$result3[465].':'.$result3[466].':'.$result3[467];
		// $old=date('d-m-Y H:i:s',strtotime($current_date_cd));
		
		/*Set_Date_Time*/
		$value=[];
		/* $type="set_date_time";
		mod_address($type); */
		$startAddress=456;
		$value[]=date("Y");
		$value[]=date("m");
		$value[]=date("d");
		$value[]=date("H");
		$value[]=date("i");
		$value[]=date("s");
		
		for($k=0;$k<=5;$k++){
		$packet = new WriteSingleRegisterRequest($startAddress, $value[$k]);
		echo 'Packet to be sent (in hex): ' . $packet->toHex() . PHP_EOL;

			try {
				$binaryData = $connection->connect()
					->sendAndReceive($packet);
				echo 'Binary received (in hex):   ' . unpack('H*', $binaryData)[1] . PHP_EOL;

				/* @var $response WriteSingleRegisterResponse */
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

				/* @var $response WriteSingleRegisterResponse */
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
			$datetimeE=date('Y-m-d H:i:s');
			$new=date('d-m-Y H:i:s');
			
			if($_GET['event_type']=='insert')
			{
				if($result3[464]=='')
				{
					$old='0-0-0 0:0:0';
				}
				$insertON="insert into set_date_time_log (chamber_seq,Date_Time,user_id,set_date_time_seq,Set_Date_Time,action,old_date_time)value('".$chember."','".$datetimeE."','".$UserId."','1','".$datetimeE."','Synchronized','".$old."')";
			}else{
				 $insertON="insert into set_date_time_log (chamber_seq,Date_Time,user_id,set_date_time_seq,Set_Date_Time,action,old_date_time)value('".$chember."','".$datetimeE."','".$UserId."','1','".$datetimeE."','Synchronized','".$old."')";
			}
	$insert_query=mysqli_query($db,$insertON);
		echo mysqli_error($db);
			
			
		/*Set_Date_Time_END*/
	
	}
/*Set Date Time*/
function mod_address($type)
{
	$db=mysqli_connect('localhost','root','Password@123','moresseh_daas');
	 $select_add="select modbusadress from  app_parm where parm_desc='$type'";
	$add_query=mysqli_query($db,$select_add);
	$add_fetch=mysqli_fetch_assoc($add_query);
	echo mysqli_error($db);
	$GLOBALS['startAddress']=$add_fetch['modbusadress'];
}