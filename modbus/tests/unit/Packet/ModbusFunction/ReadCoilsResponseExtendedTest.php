<?php

namespace Tests\unit\Packet\ModbusFunction;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Exception\ModbusException;
use ModbusTcpClient\Packet\ModbusFunction\ReadCoilsResponse;
use ModbusTcpClient\Packet\ModbusPacket;
use PHPUnit\Framework\TestCase;

class ReadCoilsResponseExtendedTest extends TestCase
{
    private function createResponse(string $rawData = "\x02\xCD\x6B", int $unitId = 0, int $transactionId = null): ReadCoilsResponse
    {
        return new ReadCoilsResponse($rawData, $unitId, $transactionId);
    }

    public function testGetFunctionCode()
    {
        $response = $this->createResponse();
        $this->assertEquals(ModbusPacket::READ_COILS, $response->getFunctionCode());
    }

    public function testGetCoils()
    {
        $response = $this->createResponse();
        $coils = $response->getCoils();

        $this->assertIsArray($coils);
        $this->assertCount(16, $coils);
    }

    public function testOffsetSetThrows()
    {
        $this->expectException(ModbusException::class);
        $this->expectExceptionMessage('setting value in response is not supported!');

        $response = $this->createResponse();
        $response[0] = true;
    }

    public function testOffsetUnsetThrows()
    {
        $this->expectException(ModbusException::class);
        $this->expectExceptionMessage('unsetting value in response is not supported!');

        $response = $this->createResponse();
        unset($response[0]);
    }

    public function testOffsetExists()
    {
        $response = $this->createResponse();
        $response = $response->withStartAddress(0);

        $this->assertTrue(isset($response[0]));
        $this->assertTrue(isset($response[15]));
        $this->assertFalse(isset($response[16]));
    }

    public function testOffsetGet()
    {
        $response = $this->createResponse();
        $response = $response->withStartAddress(0);

        // CD = 1100 1101 -> bits 0,2,3,6,7 are set
        $this->assertTrue($response[0]);  // bit 0 set
        $this->assertFalse($response[1]); // bit 1 not set
        $this->assertTrue($response[2]);  // bit 2 set
        $this->assertTrue($response[3]);  // bit 3 set
    }

    public function testOffsetGetThrowsOnOutOfBounds()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('offset out of bounds');

        $response = $this->createResponse();
        $response = $response->withStartAddress(0);

        $response[16];
    }

    public function testOffsetGetWithStartAddress()
    {
        $response = $this->createResponse();
        $response = $response->withStartAddress(100);

        // Access by absolute address
        $this->assertTrue($response[100]);
    }

    public function testOffsetGetThrowsOnNegativeOffset()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('offset out of bounds');

        $response = $this->createResponse();
        $response = $response->withStartAddress(5);

        $response[0]; // address 0 - startAddress 5 = -5, out of bounds
    }

    public function testIterator()
    {
        $response = $this->createResponse();
        $response = $response->withStartAddress(10);

        $count = 0;
        foreach ($response as $address => $coil) {
            $this->assertGreaterThanOrEqual(10, $address);
            $this->assertIsBool($coil);
            $count++;
        }

        $this->assertEquals(16, $count);
    }

    public function testToString()
    {
        $response = $this->createResponse("\x02\xCD\x6B", 3, 100);
        $binary = (string)$response;

        // Should be valid binary string
        $this->assertGreaterThan(0, strlen($binary));
    }

    public function testWithStartAddress()
    {
        $response = $this->createResponse();

        $this->assertEquals(0, $response->getStartAddress());

        $newResponse = $response->withStartAddress(50);

        // withStartAddress returns a clone
        $this->assertEquals(0, $response->getStartAddress());
        $this->assertEquals(50, $newResponse->getStartAddress());
    }

    public function testGetByteCount()
    {
        $response = $this->createResponse();
        $this->assertEquals(2, $response->getByteCount());
    }

    public function testSingleByteResponse()
    {
        // 1 byte of coils data
        $response = $this->createResponse("\x01\x05", 0, 1);

        $coils = $response->getCoils();
        $this->assertCount(8, $coils);
        // 0x05 = 0000 0101 -> bits 0 and 2 are set
        $this->assertTrue($coils[0]);
        $this->assertFalse($coils[1]);
        $this->assertTrue($coils[2]);
    }
}
