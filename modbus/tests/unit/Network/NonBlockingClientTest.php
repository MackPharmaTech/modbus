<?php

namespace Tests\unit\Network;

use ModbusTcpClient\Network\NonBlockingClient;
use PHPUnit\Framework\TestCase;

class NonBlockingClientTest extends TestCase
{
    public function testConstructorWithDefaultOptions()
    {
        $client = new NonBlockingClient();

        $reflection = new \ReflectionClass($client);
        $prop = $reflection->getProperty('options');
        $prop->setAccessible(true);
        $options = $prop->getValue($client);

        $this->assertTrue($options[NonBlockingClient::OPT_FLAT_REQUEST_RESPONSE]);
        $this->assertFalse($options[NonBlockingClient::OPT_THROW_ON_ERROR]);
    }

    public function testConstructorWithCustomOptions()
    {
        $client = new NonBlockingClient([
            NonBlockingClient::OPT_FLAT_REQUEST_RESPONSE => false,
            NonBlockingClient::OPT_THROW_ON_ERROR => true,
        ]);

        $reflection = new \ReflectionClass($client);
        $prop = $reflection->getProperty('options');
        $prop->setAccessible(true);
        $options = $prop->getValue($client);

        $this->assertFalse($options[NonBlockingClient::OPT_FLAT_REQUEST_RESPONSE]);
        $this->assertTrue($options[NonBlockingClient::OPT_THROW_ON_ERROR]);
    }

    public function testConstructorMergesWithDefaults()
    {
        $client = new NonBlockingClient([
            NonBlockingClient::OPT_THROW_ON_ERROR => true,
        ]);

        $reflection = new \ReflectionClass($client);
        $prop = $reflection->getProperty('options');
        $prop->setAccessible(true);
        $options = $prop->getValue($client);

        $this->assertTrue($options[NonBlockingClient::OPT_FLAT_REQUEST_RESPONSE]);
        $this->assertTrue($options[NonBlockingClient::OPT_THROW_ON_ERROR]);
    }

    public function testConstructorWithNullOptions()
    {
        $client = new NonBlockingClient(null);

        $reflection = new \ReflectionClass($client);
        $prop = $reflection->getProperty('options');
        $prop->setAccessible(true);
        $options = $prop->getValue($client);

        $this->assertTrue($options[NonBlockingClient::OPT_FLAT_REQUEST_RESPONSE]);
        $this->assertFalse($options[NonBlockingClient::OPT_THROW_ON_ERROR]);
    }

    public function testConstants()
    {
        $this->assertEquals('flatRequestResponse', NonBlockingClient::OPT_FLAT_REQUEST_RESPONSE);
        $this->assertEquals('throwOnError', NonBlockingClient::OPT_THROW_ON_ERROR);
    }
}
