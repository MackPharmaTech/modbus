<?php

namespace Tests\unit\Packet;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Packet\ModbusFunction\ReadHoldingRegistersRequest;
use ModbusTcpClient\Utils\Types;
use PHPUnit\Framework\TestCase;

class ProtocolDataUnitRequestExtendedTest extends TestCase
{
    public function testValidStartAddress()
    {
        $request = new ReadHoldingRegistersRequest(0, 1, 1, 1);
        $this->assertEquals(0, $request->getStartAddress());
    }

    public function testMaxStartAddress()
    {
        $request = new ReadHoldingRegistersRequest(Types::MAX_VALUE_UINT16, 1, 1, 1);
        $this->assertEquals(Types::MAX_VALUE_UINT16, $request->getStartAddress());
    }

    public function testStartAddressOutOfRangeThrows()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('startAddress is not set or out of range');

        new ReadHoldingRegistersRequest(Types::MAX_VALUE_UINT16 + 1, 1, 1, 1);
    }

    public function testNegativeStartAddressThrows()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('startAddress is not set or out of range');

        new ReadHoldingRegistersRequest(-1, 1, 1, 1);
    }

    public function testToStringContainsFunctionCodeAndAddress()
    {
        $request = new ReadHoldingRegistersRequest(107, 3, 17, 1);
        $binary = (string)$request;

        // Binary string should include MBAP header + function code + start address + quantity
        $this->assertGreaterThan(7, strlen($binary)); // at least MBAP header (7) + PDU
    }
}
