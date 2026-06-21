<?php
/**
 * Modbus Helper Functions
 *
 * Shared utilities for common Modbus TCP read/write operations,
 * replacing repetitive try/catch patterns throughout the codebase.
 */

use ModbusTcpClient\Network\BinaryStreamConnection;
use ModbusTcpClient\Packet\ModbusFunction\ReadHoldingRegistersRequest;
use ModbusTcpClient\Packet\ModbusFunction\WriteSingleRegisterRequest;
use ModbusTcpClient\Packet\ResponseFactory;
use ModbusTcpClient\Utils\Endian;

/**
 * Create a Modbus TCP connection to a PLC.
 *
 * @param string $host IP address of the PLC.
 * @param int    $port Port number (default 502).
 * @return \ModbusTcpClient\Network\BinaryStreamConnection
 */
function createModbusConnection($host, $port = 502)
{
    return BinaryStreamConnection::getBuilder()
        ->setPort($port)
        ->setHost($host)
        ->build();
}

/**
 * Read a single holding register and return its unsigned 16-bit value.
 *
 * @param BinaryStreamConnection $connection Active Modbus connection.
 * @param int                    $address    Register address to read.
 * @param int                    $unitId     Slave/unit ID (default 1).
 * @return int|null The register value, or null on failure.
 */
function readSingleRegister($connection, $address, $unitId = 1)
{
    $packet = new ReadHoldingRegistersRequest($address, 1, $unitId);
    try {
        $binaryData = $connection->connect()->sendAndReceive($packet);
        $response = ResponseFactory::parseResponseOrThrow($binaryData)->withStartAddress($address);
        foreach ($response as $addr => $word) {
            return $word->getUInt16();
        }
    } catch (\Throwable $exception) {
        return null;
    }
    return null;
}

/**
 * Read multiple holding registers and return an associative array
 * of address => Int16 value.
 *
 * @param BinaryStreamConnection $connection Active Modbus connection.
 * @param int                    $startAddress Starting register address.
 * @param int                    $quantity     Number of registers to read.
 * @param int                    $unitId       Slave/unit ID (default 1).
 * @return array|null Array of [address => int16 value], or null on failure.
 */
function readMultipleRegisters($connection, $startAddress, $quantity, $unitId = 1)
{
    $packet = new ReadHoldingRegistersRequest($startAddress, $quantity, $unitId);
    $result = [];
    try {
        $binaryData = $connection->connect()->sendAndReceive($packet);
        $response = ResponseFactory::parseResponseOrThrow($binaryData)->withStartAddress($startAddress);
        foreach ($response as $address => $word) {
            $result[$address] = $word->getInt16();
        }
        return $result;
    } catch (\Throwable $exception) {
        return null;
    }
}

/**
 * Write a value to a single holding register.
 *
 * @param BinaryStreamConnection $connection Active Modbus connection.
 * @param int                    $address    Register address.
 * @param int                    $value      Value to write.
 * @param int                    $unitId     Slave/unit ID (default 1).
 * @param bool                   $verbose    Whether to echo debug output (default false).
 * @return bool True on success, false on failure.
 */
function writeSingleRegister($connection, $address, $value, $unitId = 1, $verbose = false)
{
    $packet = new WriteSingleRegisterRequest($address, $value, $unitId);
    if ($verbose) {
        echo 'Packet to be sent (in hex): ' . $packet->toHex() . PHP_EOL;
    }
    try {
        $binaryData = $connection->connect()->sendAndReceive($packet);
        if ($verbose) {
            echo 'Binary received (in hex):   ' . unpack('H*', $binaryData)[1] . PHP_EOL;
            $response = ResponseFactory::parseResponseOrThrow($binaryData);
            echo 'Parsed packet (in hex):     ' . $response->toHex() . PHP_EOL;
            echo 'Register value parsed from packet:' . PHP_EOL;
            print_r($response->getWord()->getInt16());
        }
        return true;
    } catch (\Throwable $exception) {
        if ($verbose) {
            echo 'An exception occurred' . PHP_EOL;
            echo $exception->getMessage() . PHP_EOL;
            echo $exception->getTraceAsString() . PHP_EOL;
        }
        return false;
    }
}

/**
 * Check PLC connectivity by writing the "connected" signal (register 46 = 5).
 *
 * @param BinaryStreamConnection $connection Active Modbus connection.
 * @param int                    $unitId     Slave/unit ID (default 1).
 * @return bool True if connection confirmed, false otherwise.
 */
function checkPlcConnection($connection, $unitId = 1)
{
    return writeSingleRegister($connection, 46, 5, $unitId, false);
}

/**
 * Parse a date/time from an array of register values (Y, M, D, H, i, s).
 *
 * @param array $registers Array of int16 values.
 * @param int   $offset    Starting index in the array for year value.
 * @return string|null Formatted datetime 'Y-m-d H:i:s', or null if invalid.
 */
function parseDateTimeFromRegisters($registers, $offset = 0)
{
    if ($registers === null) {
        return null;
    }
    $keys = array_keys($registers);
    if (count($keys) < $offset + 6) {
        return null;
    }
    $baseKey = $keys[$offset] ?? $offset;

    $raw = $registers[$baseKey] . '-' . $registers[$baseKey + 1] . '-' . $registers[$baseKey + 2]
         . ' ' . $registers[$baseKey + 3] . ':' . $registers[$baseKey + 4] . ':' . $registers[$baseKey + 5];
    $parsed = date('Y-m-d H:i:s', strtotime($raw));

    $year = date('Y', strtotime($parsed));
    if ($year === '1970' || $registers[$baseKey] === 0) {
        return null;
    }
    return $parsed;
}
