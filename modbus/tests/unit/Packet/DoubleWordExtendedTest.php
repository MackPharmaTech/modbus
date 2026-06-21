<?php

namespace Tests\unit\Packet;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Packet\DoubleWord;
use ModbusTcpClient\Packet\QuadWord;
use ModbusTcpClient\Packet\Word;
use ModbusTcpClient\Utils\Endian;
use PHPUnit\Framework\TestCase;

class DoubleWordExtendedTest extends TestCase
{
    public function testCombineToQuadWord()
    {
        $high = new DoubleWord("\x00\x01\x00\x02");
        $low = new DoubleWord("\x00\x03\x00\x04");

        $quad = $high->combine($low);

        $this->assertInstanceOf(QuadWord::class, $quad);
        $this->assertEquals("\x00\x01\x00\x02\x00\x03\x00\x04", $quad->getData());
    }

    public function testGetLowBytesAsWord()
    {
        $dword = new DoubleWord("\xAA\xBB\xCC\xDD");

        $low = $dword->getLowBytesAsWord();

        $this->assertInstanceOf(Word::class, $low);
        $this->assertEquals("\xCC\xDD", $low->getData());
    }

    public function testGetHighBytesAsWord()
    {
        $dword = new DoubleWord("\xAA\xBB\xCC\xDD");

        $high = $dword->getHighBytesAsWord();

        $this->assertInstanceOf(Word::class, $high);
        $this->assertEquals("\xAA\xBB", $high->getData());
    }

    public function testConstructFromSingleByte()
    {
        $dword = new DoubleWord("\xFF");

        $this->assertEquals("\x00\x00\x00\xFF", $dword->getData());
    }

    public function testConstructFrom2Bytes()
    {
        $dword = new DoubleWord("\xFF\xFE");

        $this->assertEquals("\x00\x00\xFF\xFE", $dword->getData());
    }

    public function testConstructFrom3Bytes()
    {
        $dword = new DoubleWord("\xFF\xFE\xFD");

        $this->assertEquals("\x00\xFF\xFE\xFD", $dword->getData());
    }

    public function testThrowsOnTooManyBytes()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('DoubleWord can only be constructed from 1 to 4 bytes');

        new DoubleWord("\x01\x02\x03\x04\x05");
    }

    public function testThrowsOnEmptyData()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('DoubleWord can only be constructed from 1 to 4 bytes');

        new DoubleWord('');
    }

    public function testGetUInt32()
    {
        $dword = new DoubleWord("\x00\x01\x00\x00");
        $this->assertEquals(1, $dword->getUInt32(Endian::BIG_ENDIAN_LOW_WORD_FIRST));

        $dword = new DoubleWord("\x00\x00\x00\x01");
        $this->assertEquals(1, $dword->getUInt32(Endian::BIG_ENDIAN));
    }

    public function testGetInt32()
    {
        $dword = new DoubleWord("\xFF\xFF\xFF\xFF");
        $this->assertEquals(-1, $dword->getInt32());
    }

    public function testGetFloat()
    {
        // IEEE 754: 0x41200000 = 10.0 in BIG_ENDIAN
        $dword = new DoubleWord("\x41\x20\x00\x00");
        $this->assertEqualsWithDelta(10.0, $dword->getFloat(Endian::BIG_ENDIAN), 0.001);

        // Same value in BIG_ENDIAN_LOW_WORD_FIRST: words swapped
        $dword = new DoubleWord("\x00\x00\x41\x20");
        $this->assertEqualsWithDelta(10.0, $dword->getFloat(Endian::BIG_ENDIAN_LOW_WORD_FIRST), 0.001);
    }

    public function testGetBytes()
    {
        $dword = new DoubleWord("\x01\x02\x03\x04");
        $this->assertEquals([1, 2, 3, 4], $dword->getBytes());
    }

    public function testIsBitSet()
    {
        $dword = new DoubleWord("\x00\x00\x00\x01");
        $this->assertTrue($dword->isBitSet(0));
        $this->assertFalse($dword->isBitSet(1));
    }
}
