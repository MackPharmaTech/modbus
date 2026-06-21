<?php

namespace Tests\unit\Packet;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Packet\ModbusApplicationHeader;
use ModbusTcpClient\Utils\Types;
use PHPUnit\Framework\TestCase;

class ModbusApplicationHeaderExtendedTest extends TestCase
{
    public function testValidHeaderCreation()
    {
        $header = new ModbusApplicationHeader(5, 1, 100);

        $this->assertEquals(100, $header->getTransactionId());
        $this->assertEquals(0, $header->getProtocolId());
        $this->assertEquals(6, $header->getLength()); // 5 + 1 for unitId
        $this->assertEquals(1, $header->getUnitId());
    }

    public function testHeaderWithDefaultUnitIdAndTransactionId()
    {
        $header = new ModbusApplicationHeader(5);

        $this->assertEquals(0, $header->getUnitId());
        $this->assertGreaterThanOrEqual(1, $header->getTransactionId());
        $this->assertLessThanOrEqual(Types::MAX_VALUE_UINT16, $header->getTransactionId());
    }

    public function testHeaderThrowsOnZeroLength()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('length is not set or out of range');

        new ModbusApplicationHeader(0);
    }

    public function testHeaderThrowsOnNegativeLength()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('length is not set or out of range');

        new ModbusApplicationHeader(-1);
    }

    public function testHeaderThrowsOnUnitIdOutOfRange()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('unitId is out of range (0-247)');

        new ModbusApplicationHeader(5, 248);
    }

    public function testHeaderThrowsOnNegativeUnitId()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('unitId is out of range (0-247)');

        new ModbusApplicationHeader(5, -1);
    }

    public function testHeaderThrowsOnTransactionIdOutOfRange()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('transactionId is out of range (uint16)');

        new ModbusApplicationHeader(5, 0, Types::MAX_VALUE_UINT16 + 1);
    }

    public function testHeaderThrowsOnNegativeTransactionId()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('transactionId is out of range (uint16)');

        new ModbusApplicationHeader(5, 0, -1);
    }

    public function testToString()
    {
        $header = new ModbusApplicationHeader(5, 1, 0x0001);

        $binary = (string)$header;

        // 2 bytes transactionId + 2 bytes protocolId + 2 bytes length + 1 byte unitId = 7 bytes
        $this->assertEquals(7, strlen($binary));

        // Parse back the values
        $transactionId = Types::parseUInt16($binary[0] . $binary[1]);
        $this->assertEquals(1, $transactionId);

        $protocolId = Types::parseUInt16($binary[2] . $binary[3]);
        $this->assertEquals(0, $protocolId);

        $length = Types::parseUInt16($binary[4] . $binary[5]);
        $this->assertEquals(6, $length);

        $unitId = Types::parseByte($binary[6]);
        $this->assertEquals(1, $unitId);
    }

    public function testParseFromBinaryString()
    {
        $original = new ModbusApplicationHeader(5, 3, 42);
        $binary = (string)$original;

        // Pad to at least 8 bytes for a valid "packet"
        $binary .= "\x03"; // function code byte

        $parsed = ModbusApplicationHeader::parse($binary);

        $this->assertEquals(42, $parsed->getTransactionId());
        $this->assertEquals(3, $parsed->getUnitId());
    }

    public function testParseThrowsOnShortData()
    {
        $this->expectException(\ModbusTcpClient\Exception\ModbusException::class);
        $this->expectExceptionMessage('Data length too short to be valid header!');

        ModbusApplicationHeader::parse("\x00\x01\x00");
    }

    public function testHeaderWithMaxValidUnitId()
    {
        $header = new ModbusApplicationHeader(5, 247);
        $this->assertEquals(247, $header->getUnitId());
    }

    public function testHeaderWithMinValidUnitId()
    {
        $header = new ModbusApplicationHeader(5, 0);
        $this->assertEquals(0, $header->getUnitId());
    }

    public function testHeaderWithMaxLength()
    {
        $header = new ModbusApplicationHeader(Types::MAX_VALUE_UINT16);
        $this->assertEquals(Types::MAX_VALUE_UINT16 + 1, $header->getLength());
    }
}
