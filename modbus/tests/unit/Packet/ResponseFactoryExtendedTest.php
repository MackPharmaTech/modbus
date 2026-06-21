<?php

namespace Tests\unit\Packet;

use ModbusTcpClient\Exception\ModbusException;
use ModbusTcpClient\Exception\ParseException;
use ModbusTcpClient\Packet\ErrorResponse;
use ModbusTcpClient\Packet\ModbusApplicationHeader;
use ModbusTcpClient\Packet\ModbusFunction\ReadHoldingRegistersResponse;
use ModbusTcpClient\Packet\ModbusPacket;
use ModbusTcpClient\Packet\ResponseFactory;
use PHPUnit\Framework\TestCase;

class ResponseFactoryExtendedTest extends TestCase
{
    public function testParseResponseThrowsOnNull()
    {
        $this->expectException(ModbusException::class);
        $this->expectExceptionMessage('Response null or data length too short to be valid packet!');

        ResponseFactory::parseResponse(null);
    }

    public function testParseResponseThrowsOnShortData()
    {
        $this->expectException(ModbusException::class);
        $this->expectExceptionMessage('Response null or data length too short to be valid packet!');

        ResponseFactory::parseResponse("\x00\x01\x00\x00\x00\x06\x11\x06");
    }

    public function testParseResponseThrowsOnEmptyString()
    {
        $this->expectException(ModbusException::class);
        $this->expectExceptionMessage('Response null or data length too short to be valid packet!');

        ResponseFactory::parseResponse('');
    }

    public function testParseResponseOrThrowWithValidResponse()
    {
        // ReadHoldingRegisters response
        $data = "\x81\x80\x00\x00\x00\x05\x01\x03\x02\x00\x03";

        $response = ResponseFactory::parseResponseOrThrow($data);

        $this->assertInstanceOf(ReadHoldingRegistersResponse::class, $response);
        $this->assertEquals(ModbusPacket::READ_HOLDING_REGISTERS, $response->getFunctionCode());
    }

    public function testParseResponseOrThrowWithErrorResponse()
    {
        $this->expectException(ModbusException::class);
        $this->expectExceptionMessage('Illegal data value');

        $data = "\xda\x87\x00\x00\x00\x03\x00\x81\x03";

        ResponseFactory::parseResponseOrThrow($data);
    }

    public function testParseResponseThrowsOnUnknownFunctionCode()
    {
        $this->expectException(ParseException::class);
        $this->expectExceptionMessage("Unknown function code '17' read from response packet");

        // Function code 0x11 = 17 is unknown
        $data = "\x81\x80\x00\x00\x00\x06\x03\x11\x00\x01\x00\x0A";

        ResponseFactory::parseResponse($data);
    }

    public function testParseErrorResponseWithDifferentErrorCodes()
    {
        // Error code 1: Illegal function
        $data = "\xda\x87\x00\x00\x00\x03\x00\x81\x01";
        $response = ResponseFactory::parseResponse($data);
        $this->assertInstanceOf(ErrorResponse::class, $response);
        $this->assertEquals(1, $response->getErrorCode());

        // Error code 2: Illegal data address
        $data = "\xda\x87\x00\x00\x00\x03\x00\x81\x02";
        $response = ResponseFactory::parseResponse($data);
        $this->assertInstanceOf(ErrorResponse::class, $response);
        $this->assertEquals(2, $response->getErrorCode());
    }

    public function testParseResponseOrThrowErrorCodeIsSet()
    {
        $data = "\xda\x87\x00\x00\x00\x03\x00\x81\x03";

        try {
            ResponseFactory::parseResponseOrThrow($data);
            $this->fail('Expected ModbusException was not thrown');
        } catch (ModbusException $e) {
            $this->assertEquals(3, $e->getCode());
        }
    }
}
