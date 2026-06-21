<?php

namespace Tests\unit\Packet\ModbusFunction;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Exception\ModbusException;
use ModbusTcpClient\Packet\DoubleWord;
use ModbusTcpClient\Packet\ModbusFunction\ReadHoldingRegistersResponse;
use ModbusTcpClient\Packet\ModbusPacket;
use ModbusTcpClient\Packet\QuadWord;
use ModbusTcpClient\Packet\Word;
use PHPUnit\Framework\TestCase;

class ReadHoldingRegistersResponseExtendedTest extends TestCase
{
    private function createResponse(string $rawData = "\x04\x00\x01\x00\x02", int $unitId = 0, int $transactionId = null): ReadHoldingRegistersResponse
    {
        return new ReadHoldingRegistersResponse($rawData, $unitId, $transactionId);
    }

    public function testGetFunctionCode()
    {
        $response = $this->createResponse();
        $this->assertEquals(ModbusPacket::READ_HOLDING_REGISTERS, $response->getFunctionCode());
    }

    public function testGetData()
    {
        $response = $this->createResponse();
        $this->assertEquals([0, 1, 0, 2], $response->getData());
    }

    public function testGetWords()
    {
        $response = $this->createResponse();
        $response = $response->withStartAddress(0);
        $words = $response->getWords();

        $this->assertCount(2, $words);
        $this->assertInstanceOf(Word::class, $words[0]);
        $this->assertEquals(1, $words[0]->getUInt16());
        $this->assertInstanceOf(Word::class, $words[1]);
        $this->assertEquals(2, $words[1]->getUInt16());
    }

    public function testAsWordsThrowsOnOddByteCount()
    {
        $this->expectException(ModbusException::class);
        $this->expectExceptionMessage('getWords needs packet byte count to be multiple of 2');

        // 3 bytes of data - odd count
        $response = new ReadHoldingRegistersResponse("\x03\x00\x01\x02", 0, 1);
        iterator_to_array($response->asWords());
    }

    public function testGetDoubleWords()
    {
        // 4 bytes of data = 1 double word
        $response = new ReadHoldingRegistersResponse("\x04\x00\x01\x00\x02", 0, 1);
        $response = $response->withStartAddress(0);
        $dwords = $response->getDoubleWords();

        $this->assertCount(1, $dwords);
        $this->assertInstanceOf(DoubleWord::class, $dwords[0]);
    }

    public function testAsDoubleWordsThrowsOnNonMultipleOf4()
    {
        $this->expectException(ModbusException::class);
        $this->expectExceptionMessage('getDoubleWords needs packet byte count to be multiple of 4');

        // 2 bytes of data - not multiple of 4
        $response = new ReadHoldingRegistersResponse("\x02\x00\x01", 0, 1);
        iterator_to_array($response->asDoubleWords());
    }

    public function testOffsetSetThrows()
    {
        $this->expectException(ModbusException::class);
        $this->expectExceptionMessage('setting value in response is not supported!');

        $response = $this->createResponse();
        $response[0] = 'value';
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
        $this->assertTrue(isset($response[1]));
        $this->assertFalse(isset($response[2])); // only 2 words
    }

    public function testOffsetGet()
    {
        $response = $this->createResponse();
        $response = $response->withStartAddress(0);

        $word = $response[0];
        $this->assertInstanceOf(Word::class, $word);
        $this->assertEquals(1, $word->getUInt16());

        $word = $response[1];
        $this->assertInstanceOf(Word::class, $word);
        $this->assertEquals(2, $word->getUInt16());
    }

    public function testOffsetGetThrowsOutOfBounds()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('offset out of bounds');

        $response = $this->createResponse();
        $response = $response->withStartAddress(0);

        $response[5];
    }

    public function testGetWordAt()
    {
        $response = $this->createResponse();
        $response = $response->withStartAddress(10);

        $word = $response->getWordAt(10);
        $this->assertInstanceOf(Word::class, $word);
        $this->assertEquals(1, $word->getUInt16());
    }

    public function testGetDoubleWordAt()
    {
        $response = $this->createResponse();
        $response = $response->withStartAddress(0);

        $dword = $response->getDoubleWordAt(0);
        $this->assertInstanceOf(DoubleWord::class, $dword);
        $this->assertEquals("\x00\x01\x00\x02", $dword->getData());
    }

    public function testGetDoubleWordAtThrowsOutOfBounds()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('address out of bounds');

        $response = $this->createResponse();
        $response = $response->withStartAddress(0);

        $response->getDoubleWordAt(3); // would need 4 bytes starting from position 6
    }

    public function testGetQuadWordAt()
    {
        // 8 bytes of data = 1 quad word
        $rawData = "\x08\x00\x01\x00\x02\x00\x03\x00\x04";
        $response = new ReadHoldingRegistersResponse($rawData, 0, 1);
        $response = $response->withStartAddress(0);

        $qword = $response->getQuadWordAt(0);
        $this->assertInstanceOf(QuadWord::class, $qword);
        $this->assertEquals("\x00\x01\x00\x02\x00\x03\x00\x04", $qword->getData());
    }

    public function testGetQuadWordAtThrowsOutOfBounds()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('address out of bounds');

        $response = $this->createResponse();
        $response = $response->withStartAddress(0);

        $response->getQuadWordAt(0); // only 4 bytes, needs 8
    }

    public function testGetAsciiStringAt()
    {
        // "He" as register data: H=0x48, e=0x65
        $rawData = "\x02\x48\x65";
        $response = new ReadHoldingRegistersResponse($rawData, 0, 1);
        $response = $response->withStartAddress(0);

        $string = $response->getAsciiStringAt(0, 2);
        $this->assertIsString($string);
    }

    public function testGetAsciiStringAtThrowsOnOutOfBoundsStart()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('startFromWord out of bounds');

        $response = $this->createResponse();
        $response = $response->withStartAddress(0);

        $response->getAsciiStringAt(10, 2);
    }

    public function testGetAsciiStringAtThrowsOnZeroLength()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('length out of bounds');

        $response = $this->createResponse();
        $response = $response->withStartAddress(0);

        $response->getAsciiStringAt(0, 0);
    }

    public function testIterator()
    {
        $response = $this->createResponse();
        $response = $response->withStartAddress(100);

        $count = 0;
        foreach ($response as $address => $word) {
            $this->assertInstanceOf(Word::class, $word);
            $this->assertGreaterThanOrEqual(100, $address);
            $count++;
        }
        $this->assertEquals(2, $count);
    }

    public function testToString()
    {
        $response = $this->createResponse("\x04\x00\x01\x00\x02", 1, 100);
        $binary = (string)$response;

        $this->assertGreaterThan(0, strlen($binary));
    }

    public function testWithStartAddress()
    {
        $response = $this->createResponse();
        $this->assertEquals(0, $response->getStartAddress());

        $clone = $response->withStartAddress(42);
        $this->assertEquals(42, $clone->getStartAddress());
        $this->assertEquals(0, $response->getStartAddress()); // original unchanged
    }
}
