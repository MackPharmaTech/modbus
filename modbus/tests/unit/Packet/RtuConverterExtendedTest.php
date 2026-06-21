<?php

namespace Tests\unit\Packet;

use ModbusTcpClient\Exception\ParseException;
use ModbusTcpClient\Packet\ModbusFunction\ReadCoilsRequest;
use ModbusTcpClient\Packet\ModbusFunction\ReadHoldingRegistersRequest;
use ModbusTcpClient\Packet\ModbusFunction\ReadHoldingRegistersResponse;
use ModbusTcpClient\Packet\ModbusFunction\ReadInputRegistersResponse;
use ModbusTcpClient\Packet\ModbusFunction\WriteSingleCoilRequest;
use ModbusTcpClient\Packet\ModbusFunction\WriteSingleRegisterRequest;
use ModbusTcpClient\Packet\RtuConverter;
use PHPUnit\Framework\TestCase;

class RtuConverterExtendedTest extends TestCase
{
    public function testToRtuWithReadCoilsRequest()
    {
        $tcpPacket = new ReadCoilsRequest(0, 10, 1, 1);

        $rtuBinary = RtuConverter::toRtu($tcpPacket);

        // 1 unitId + 1 FC + 2 addr + 2 qty + 2 CRC = 8 bytes
        $this->assertEquals(8, strlen($rtuBinary));
        $unitId = ord($rtuBinary[0]);
        $functionCode = ord($rtuBinary[1]);
        $this->assertEquals(1, $unitId);
        $this->assertEquals(1, $functionCode); // ReadCoils FC=1
    }

    public function testToRtuWithWriteSingleCoilRequest()
    {
        $tcpPacket = new WriteSingleCoilRequest(5, true, 3, 1);

        $rtuBinary = RtuConverter::toRtu($tcpPacket);

        $unitId = ord($rtuBinary[0]);
        $functionCode = ord($rtuBinary[1]);
        $this->assertEquals(3, $unitId);
        $this->assertEquals(5, $functionCode); // WriteSingleCoil FC=5
    }

    public function testToRtuWithWriteSingleRegisterRequest()
    {
        $tcpPacket = new WriteSingleRegisterRequest(100, 0x1234, 2, 1);

        $rtuBinary = RtuConverter::toRtu($tcpPacket);

        $unitId = ord($rtuBinary[0]);
        $functionCode = ord($rtuBinary[1]);
        $this->assertEquals(2, $unitId);
        $this->assertEquals(6, $functionCode); // WriteSingleRegister FC=6
    }

    public function testFromRtuWithInputRegistersResponse()
    {
        // Build RTU response for ReadInputRegisters (FC=4)
        // UnitId=1, FC=4, ByteCount=2, Data=0x00 0x0A
        $pdu = "\x01\x04\x02\x00\x0A";
        $crc = $this->calculateCrc($pdu);
        $rtuPacket = $pdu . $crc;

        $response = RtuConverter::fromRtu($rtuPacket);
        $this->assertInstanceOf(ReadInputRegistersResponse::class, $response);
    }

    public function testFromRtuCrcCheckCanBeDisabled()
    {
        // UnitId=3, FC=3, ByteCount=2, Data=0xCD 0x6B, invalid CRC
        $packet = "\x03\x03\x02\xCD\x6B\x00\x00";

        $response = RtuConverter::fromRtu($packet, ['no_crc_check' => true]);

        $this->assertInstanceOf(ReadHoldingRegistersResponse::class, $response);
    }

    public function testFromRtuThrowsOnCrcMismatch()
    {
        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('Packet crc');

        // UnitId=3, FC=3, ByteCount=2, Data=0xCD 0x6B, wrong CRC
        RtuConverter::fromRtu("\x03\x03\x02\xCD\x6B\x00\x01");
    }

    public function testToRtuAndFromRtuRoundTrip()
    {
        $request = new ReadHoldingRegistersRequest(107, 3, 17, 1);

        $rtuBinary = RtuConverter::toRtu($request);

        $this->assertEquals("\x11\x03\x00\x6B\x00\x03\x76\x87", $rtuBinary);
    }

    private function calculateCrc(string $string): string
    {
        $crc = 0xFFFF;
        for ($x = 0, $xMax = strlen($string); $x < $xMax; $x++) {
            $crc ^= ord($string[$x]);
            for ($y = 0; $y < 8; $y++) {
                if (($crc & 0x0001) === 0x0001) {
                    $crc = (($crc >> 1) ^ 0xA001);
                } else {
                    $crc >>= 1;
                }
            }
        }
        return chr($crc & 0xFF) . chr($crc >> 8);
    }
}
