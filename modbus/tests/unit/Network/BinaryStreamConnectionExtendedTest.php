<?php

namespace Tests\unit\Network;

use ModbusTcpClient\Network\BinaryStreamConnection;
use ModbusTcpClient\Network\IOException;
use PHPUnit\Framework\TestCase;

class BinaryStreamConnectionExtendedTest extends TestCase
{
    public function testConnectWithUri()
    {
        $this->expectException(IOException::class);
        $this->expectExceptionMessage('Unable to create client socket to');

        $connection = BinaryStreamConnection::getBuilder()
            ->setUri('tcp://192.0.2.1:9999')
            ->setConnectTimeoutSec(0.1)
            ->build();

        $connection->connect();
    }

    public function testConnectWithTcpProtocol()
    {
        $this->expectException(IOException::class);

        $connection = BinaryStreamConnection::getBuilder()
            ->setHost('192.0.2.1')
            ->setPort(9999)
            ->setProtocol('TCP')
            ->setConnectTimeoutSec(0.1)
            ->build();

        $connection->connect();
    }

    public function testConnectWithUdpProtocol()
    {
        $connection = BinaryStreamConnection::getBuilder()
            ->setHost('127.0.0.1')
            ->setPort(59999)
            ->setProtocol('UDP')
            ->setConnectTimeoutSec(0.5)
            ->build();

        $result = $connection->connect();

        $this->assertInstanceOf(BinaryStreamConnection::class, $result);
        $this->assertNotNull($connection->getStream());

        $connection->close();
    }

    public function testConnectWithInvalidProtocolThrows()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Unknown protocol, should be 'TCP' or 'UDP'");

        $connection = BinaryStreamConnection::getBuilder()
            ->setHost('127.0.0.1')
            ->setPort(59999)
            ->setProtocol('INVALID')
            ->setConnectTimeoutSec(0.1)
            ->build();

        $connection->connect();
    }

    public function testConnectWithClientBinding()
    {
        $connection = BinaryStreamConnection::getBuilder()
            ->setHost('127.0.0.1')
            ->setPort(59999)
            ->setProtocol('UDP')
            ->setClient('127.0.0.1')
            ->setClientPort(0)
            ->setConnectTimeoutSec(0.5)
            ->build();

        $result = $connection->connect();
        $this->assertInstanceOf(BinaryStreamConnection::class, $result);

        $connection->close();
    }

    public function testSendThrowsWhenStreamClosed()
    {
        $this->expectException(IOException::class);
        $this->expectExceptionMessage('Can not write - stream closed by the peer');

        $connection = BinaryStreamConnection::getBuilder()
            ->setHost('127.0.0.1')
            ->setPort(59999)
            ->setProtocol('UDP')
            ->setConnectTimeoutSec(0.5)
            ->build();

        $connection->connect();
        $connection->close();

        $connection->send("\x00\x01");
    }

    public function testSendReturnsConnection()
    {
        $connection = BinaryStreamConnection::getBuilder()
            ->setHost('127.0.0.1')
            ->setPort(59999)
            ->setProtocol('UDP')
            ->setConnectTimeoutSec(0.5)
            ->build();

        $connection->connect();

        $result = $connection->send("\x00\x01");
        $this->assertInstanceOf(BinaryStreamConnection::class, $result);

        $connection->close();
    }

    public function testCloseIdempotent()
    {
        $connection = BinaryStreamConnection::getBuilder()
            ->setHost('127.0.0.1')
            ->setPort(59999)
            ->setProtocol('UDP')
            ->setConnectTimeoutSec(0.5)
            ->build();

        $connection->connect();
        $connection->close();
        $connection->close(); // should not throw

        $this->assertNull($connection->getStream());
    }

    public function testGetStreamReturnsResource()
    {
        $connection = BinaryStreamConnection::getBuilder()
            ->setHost('127.0.0.1')
            ->setPort(59999)
            ->setProtocol('UDP')
            ->setConnectTimeoutSec(0.5)
            ->build();

        $connection->connect();

        $stream = $connection->getStream();
        $this->assertIsResource($stream);

        $connection->close();
    }

    public function testConnectWithLogger()
    {
        $logger = $this->createMock(\Psr\Log\LoggerInterface::class);
        $logger->expects($this->atLeastOnce())
            ->method('debug')
            ->with('Connected');

        $connection = BinaryStreamConnection::getBuilder()
            ->setHost('127.0.0.1')
            ->setPort(59999)
            ->setProtocol('UDP')
            ->setConnectTimeoutSec(0.5)
            ->setLogger($logger)
            ->build();

        $connection->connect();
        $connection->close();
    }

    public function testSendWithLogger()
    {
        $logger = $this->createMock(\Psr\Log\LoggerInterface::class);
        $logger->expects($this->exactly(2))
            ->method('debug');

        $connection = BinaryStreamConnection::getBuilder()
            ->setHost('127.0.0.1')
            ->setPort(59999)
            ->setProtocol('UDP')
            ->setConnectTimeoutSec(0.5)
            ->setLogger($logger)
            ->build();

        $connection->connect();
        $connection->send("\x00\x01");
        $connection->close();
    }
}
