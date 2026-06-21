<?php

namespace Tests\unit\Utils;

use ModbusTcpClient\Exception\InvalidArgumentException;
use ModbusTcpClient\Exception\OverflowException;
use ModbusTcpClient\Exception\ParseException;
use ModbusTcpClient\Utils\Endian;
use ModbusTcpClient\Utils\Types;
use PHPUnit\Framework\TestCase;

class TypesExtendedTest extends TestCase
{
    public function testParseUInt16ThrowsOnUnsupportedEndianness()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported endianness given!');

        // Use a value that has neither BIG_ENDIAN nor LITTLE_ENDIAN bits set
        Types::parseUInt16("\x00\x01", 0);
    }

    public function testParseInt16ThrowsOnUnsupportedEndianness()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported endianness given!');

        Types::parseInt16("\x00\x01", 0);
    }

    public function testParseUInt32ThrowsOnUnsupportedEndianness()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported endianness given!');

        Types::parseUInt32("\x00\x00\x00\x01", 0);
    }

    public function testParseInt32ThrowsOnUnsupportedEndianness()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported endianness given!');

        Types::parseInt32("\x00\x00\x00\x01", 0);
    }

    public function testParseFloatThrowsOnUnsupportedEndianness()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported endianness given!');

        Types::parseFloat("\x00\x00\x00\x00", 0);
    }

    public function testParseUInt64ThrowsOnShortData()
    {
        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('binaryData must be 8 bytes in length');

        Types::parseUInt64("\x00\x01\x02\x03\x04\x05\x06");
    }

    public function testParseInt64ThrowsOnShortData()
    {
        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('binaryData must be 8 bytes in length');

        Types::parseInt64("\x00\x01\x02\x03\x04\x05\x06");
    }

    public function testParseUInt64ThrowsOnUnsupportedEndianness()
    {
        if (PHP_INT_SIZE === 4) {
            $this->markTestSkipped('64-bit format codes are not available for 32-bit versions of PHP');
        }

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported endianness given!');

        Types::parseUInt64("\x00\x00\x00\x00\x00\x00\x00\x01", 0);
    }

    public function testParseInt64ThrowsOnUnsupportedEndianness()
    {
        if (PHP_INT_SIZE === 4) {
            $this->markTestSkipped('64-bit format codes are not available for 32-bit versions of PHP');
        }

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported endianness given!');

        Types::parseInt64("\x00\x00\x00\x00\x00\x00\x00\x01", 0);
    }

    public function testParseUInt64ThrowsOnOverflow()
    {
        if (PHP_INT_SIZE === 4) {
            $this->markTestSkipped('64-bit format codes are not available for 32-bit versions of PHP');
        }

        $this->expectException(OverflowException::class);
        $this->expectExceptionMessage('64-bit PHP supports only up to 63-bit signed integers');

        Types::parseUInt64("\xFF\xFF\xFF\xFF\xFF\xFF\xFF\xFF", Endian::BIG_ENDIAN);
    }

    public function testToInt16OverflowThrows()
    {
        $this->expectException(OverflowException::class);
        $this->expectExceptionMessage('Data out of int16 range');

        Types::toInt16(32768);
    }

    public function testToInt16UnderflowThrows()
    {
        $this->expectException(OverflowException::class);
        $this->expectExceptionMessage('Data out of int16 range');

        Types::toInt16(-32769);
    }

    public function testToUint16OverflowThrows()
    {
        $this->expectException(OverflowException::class);
        $this->expectExceptionMessage('Data out of uint16 range');

        Types::toUint16(65536);
    }

    public function testToUint16UnderflowThrows()
    {
        $this->expectException(OverflowException::class);
        $this->expectExceptionMessage('Data out of uint16 range');

        Types::toUint16(-1);
    }

    public function testToInt32OverflowThrows()
    {
        $this->expectException(OverflowException::class);
        $this->expectExceptionMessage('Data out of int32 range');

        Types::toInt32(2147483648);
    }

    public function testToUint32OverflowThrows()
    {
        $this->expectException(OverflowException::class);
        $this->expectExceptionMessage('Data out of int32 range');

        Types::toUint32(4294967296);
    }

    public function testToUint64UnderflowThrows()
    {
        $this->expectException(OverflowException::class);
        $this->expectExceptionMessage('Data out of uint64 range');

        Types::toUint64(-1);
    }

    public function testToInt16WithoutRangeCheck()
    {
        $result = Types::toInt16(40000, Endian::BIG_ENDIAN, false);
        $this->assertEquals(2, strlen($result));
    }

    public function testToUint16WithoutRangeCheck()
    {
        $result = Types::toUint16(70000, Endian::BIG_ENDIAN, false);
        $this->assertEquals(2, strlen($result));
    }

    public function testToInt32WithoutRangeCheck()
    {
        $result = Types::toInt32(3000000000, Endian::BIG_ENDIAN, false);
        $this->assertEquals(4, strlen($result));
    }

    public function testToUint32WithoutRangeCheck()
    {
        $result = Types::toUint32(5000000000, Endian::BIG_ENDIAN, false);
        $this->assertEquals(4, strlen($result));
    }

    public function testToUint64WithoutRangeCheck()
    {
        $result = Types::toUint64(0, Endian::BIG_ENDIAN, false);
        $this->assertEquals(8, strlen($result));
    }

    public function testToRegister()
    {
        $this->assertEquals("\x00\x01", Types::toRegister(1));
        $this->assertEquals("\xFF\xFF", Types::toRegister(65535));
        $this->assertEquals("\x00\x00", Types::toRegister(0));
        $this->assertEquals("\x00\x00", Types::toRegister(0x10000)); // masked to 16 bits
    }

    public function testToByte()
    {
        $this->assertEquals("\x00", Types::toByte(0));
        $this->assertEquals("\x01", Types::toByte(1));
        $this->assertEquals("\xFF", Types::toByte(255));
    }

    public function testParseByteArray()
    {
        $this->assertEquals([0, 1, 255], Types::parseByteArray("\x00\x01\xFF"));
        $this->assertEquals([170], Types::parseByteArray("\xAA"));
    }

    public function testByteArrayToByte()
    {
        $this->assertEquals("\x00\x01\xFF", Types::byteArrayToByte([0, 1, 255]));
    }

    public function testBooleanArrayToByteArraySingleBit()
    {
        $this->assertEquals([1], Types::booleanArrayToByteArray([true]));
        $this->assertEquals([0], Types::booleanArrayToByteArray([false]));
    }

    public function testBinaryStringToBooleanArraySingleByte()
    {
        $result = Types::binaryStringToBooleanArray("\x01");
        $this->assertCount(8, $result);
        $this->assertTrue($result[0]);
        $this->assertFalse($result[1]);
    }

    public function testIsBitSetWithNullReturnsfalse()
    {
        $this->assertFalse(Types::isBitSet(null, 0));
    }

    public function testIsBitSetWithString()
    {
        $this->assertTrue(Types::isBitSet("\x01", 0));
        $this->assertFalse(Types::isBitSet("\x01", 1));
        $this->assertTrue(Types::isBitSet("\x80", 7));
    }

    public function testIsBitSetWithInt()
    {
        $this->assertTrue(Types::isBitSet(1, 0));
        $this->assertFalse(Types::isBitSet(1, 1));
        $this->assertTrue(Types::isBitSet(255, 7));
    }

    public function testIsBitSetThrowsOnTooHighBit()
    {
        $this->expectException(InvalidArgumentException::class);

        if (PHP_INT_SIZE === 4) {
            Types::isBitSet(1, 32);
        } else {
            Types::isBitSet(1, 64);
        }
    }

    public function testToStringBigEndianEmpty()
    {
        $result = Types::toString('', 2, null, Endian::BIG_ENDIAN);
        $this->assertEquals(4, strlen($result));
        $this->assertEquals("\x00\x00\x00\x00", $result);
    }

    public function testToStringBigEndian()
    {
        $result = Types::toString('AB', 2, null, Endian::BIG_ENDIAN);
        $this->assertEquals(4, strlen($result));
    }

    public function testToStringLittleEndian()
    {
        $result = Types::toString('AB', 2, null, Endian::LITTLE_ENDIAN);
        $this->assertEquals(4, strlen($result));
    }

    public function testToStringLowWordFirst()
    {
        $result = Types::toString('ABCD', 3, null, Endian::BIG_ENDIAN_LOW_WORD_FIRST);
        $this->assertEquals(6, strlen($result));
    }

    public function testToStringWithEncoding()
    {
        $result = Types::toString('ABC', 2, 'ASCII', Endian::BIG_ENDIAN);
        $this->assertEquals(4, strlen($result));
    }

    public function testParseStringFromRegisterWithBigEndianOddBytes()
    {
        // Odd number of bytes: last byte should be in correct place
        $result = Types::parseAsciiStringFromRegister("\x42\x41\x43", 0, Endian::BIG_ENDIAN);
        $this->assertIsString($result);
    }

    public function testParseStringFromRegisterWithLengthGreaterThanData()
    {
        $result = Types::parseAsciiStringFromRegister("\x41\x42", 100, Endian::LITTLE_ENDIAN);
        $this->assertIsString($result);
        $this->assertLessThanOrEqual(2, strlen($result));
    }

    public function testParseFloatLowWordFirst()
    {
        $float = Types::parseFloat("\xcc\xcd\x3f\xec", Endian::BIG_ENDIAN_LOW_WORD_FIRST);
        $this->assertEqualsWithDelta(1.85, $float, 0.001);
    }

    public function testToRealRoundTrip()
    {
        $original = 3.14;
        $binary = Types::toReal($original, Endian::BIG_ENDIAN);
        $parsed = Types::parseFloat($binary, Endian::BIG_ENDIAN);
        $this->assertEqualsWithDelta($original, $parsed, 0.001);
    }

    public function testParseUInt64LowWordFirst()
    {
        if (PHP_INT_SIZE === 4) {
            $this->markTestSkipped('64-bit format codes are not available for 32-bit versions of PHP');
        }

        $result = Types::parseUInt64("\x00\x01\x00\x00\x00\x00\x00\x00", Endian::BIG_ENDIAN_LOW_WORD_FIRST);
        $this->assertEquals(1, $result);
    }

    public function testParseInt64LowWordFirst()
    {
        if (PHP_INT_SIZE === 4) {
            $this->markTestSkipped('64-bit format codes are not available for 32-bit versions of PHP');
        }

        $result = Types::parseInt64("\x00\x01\x00\x00\x00\x00\x00\x00", Endian::BIG_ENDIAN_LOW_WORD_FIRST);
        $this->assertEquals(1, $result);
    }

    public function testToInt64RoundTrip()
    {
        if (PHP_INT_SIZE === 4) {
            $this->markTestSkipped('64-bit format codes are not available for 32-bit versions of PHP');
        }

        $binary = Types::toInt64(12345678, Endian::BIG_ENDIAN);
        $result = Types::parseInt64($binary, Endian::BIG_ENDIAN);
        $this->assertEquals(12345678, $result);
    }

    public function testToUint64RoundTrip()
    {
        if (PHP_INT_SIZE === 4) {
            $this->markTestSkipped('64-bit format codes are not available for 32-bit versions of PHP');
        }

        $binary = Types::toUint64(12345678, Endian::BIG_ENDIAN);
        $result = Types::parseUInt64($binary, Endian::BIG_ENDIAN);
        $this->assertEquals(12345678, $result);
    }
}
