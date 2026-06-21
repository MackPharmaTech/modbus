<?php

namespace Tests\unit\Network;

use ModbusTcpClient\Network\IOException;
use ModbusTcpClient\Network\StreamHandler;
use PHPUnit\Framework\TestCase;

class StreamHandlerTestClass
{
    use StreamHandler;

    public function callReceiveFrom(array $readStreams, float $timeout = null, $logger = null): array
    {
        return $this->receiveFrom($readStreams, $timeout, $logger);
    }
}

class StreamHandlerTest extends TestCase
{
    public function testReceiveFromWithData()
    {
        $handler = new StreamHandlerTestClass();

        $pair = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        stream_set_blocking($pair[0], false);
        stream_set_blocking($pair[1], false);

        fwrite($pair[1], "\x01\x02\x03");

        $result = $handler->callReceiveFrom([$pair[0]], 0.5);

        $this->assertCount(1, $result);
        $this->assertEquals("\x01\x02\x03", $result[0]);

        fclose($pair[0]);
        fclose($pair[1]);
    }

    public function testReceiveFromWithMultipleStreams()
    {
        $handler = new StreamHandlerTestClass();

        $pair1 = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        $pair2 = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        stream_set_blocking($pair1[0], false);
        stream_set_blocking($pair1[1], false);
        stream_set_blocking($pair2[0], false);
        stream_set_blocking($pair2[1], false);

        fwrite($pair1[1], "\xAA\xBB");
        fwrite($pair2[1], "\xCC\xDD");

        $result = $handler->callReceiveFrom(
            ['first' => $pair1[0], 'second' => $pair2[0]],
            0.5
        );

        $this->assertCount(2, $result);
        $this->assertEquals("\xAA\xBB", $result['first']);
        $this->assertEquals("\xCC\xDD", $result['second']);

        fclose($pair1[0]);
        fclose($pair1[1]);
        fclose($pair2[0]);
        fclose($pair2[1]);
    }

    public function testReceiveFromUsesDefaultTimeout()
    {
        $handler = new StreamHandlerTestClass();

        $pair = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        stream_set_blocking($pair[0], false);
        stream_set_blocking($pair[1], false);

        fwrite($pair[1], "\x01");

        $result = $handler->callReceiveFrom([$pair[0]]);

        $this->assertCount(1, $result);
        $this->assertEquals("\x01", $result[0]);

        fclose($pair[0]);
        fclose($pair[1]);
    }

    public function testReceiveFromThrowsOnTimeout()
    {
        $handler = new StreamHandlerTestClass();

        $pair = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        stream_set_blocking($pair[0], false);
        stream_set_blocking($pair[1], false);

        $this->expectException(IOException::class);
        $this->expectExceptionMessage('Read total timeout expired');

        $handler->callReceiveFrom([$pair[0]], 0.01);

        fclose($pair[0]);
        fclose($pair[1]);
    }

    public function testReceiveFromWithLogger()
    {
        $handler = new StreamHandlerTestClass();

        $logger = $this->createMock(\Psr\Log\LoggerInterface::class);
        $logger->expects($this->atLeastOnce())
            ->method('debug');

        $pair = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        stream_set_blocking($pair[0], false);
        stream_set_blocking($pair[1], false);

        fwrite($pair[1], "\x01\x02");

        $result = $handler->callReceiveFrom([$pair[0]], 0.5, $logger);

        $this->assertCount(1, $result);

        fclose($pair[0]);
        fclose($pair[1]);
    }
}
