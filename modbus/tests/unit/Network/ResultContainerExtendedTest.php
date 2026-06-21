<?php

namespace Tests\unit\Network;

use ModbusTcpClient\Exception\ModbusException;
use ModbusTcpClient\Network\ResultContainer;
use PHPUnit\Framework\TestCase;

class ResultContainerExtendedTest extends TestCase
{
    public function testOffsetGetReturnsValue()
    {
        $c = new ResultContainer(['temperature' => 100, 'pressure' => 200], []);

        $this->assertEquals(100, $c['temperature']);
        $this->assertEquals(200, $c['pressure']);
    }

    public function testOffsetGetReturnsNullForMissing()
    {
        $c = new ResultContainer(['temperature' => 100], []);

        $this->assertNull($c['nonexistent']);
    }

    public function testOffsetSetThrows()
    {
        $this->expectException(ModbusException::class);
        $this->expectExceptionMessage('setting value is not supported!');

        $c = new ResultContainer([], []);
        $c['key'] = 'value';
    }

    public function testOffsetUnsetThrows()
    {
        $this->expectException(ModbusException::class);
        $this->expectExceptionMessage('un-setting value is not supported!');

        $c = new ResultContainer(['key' => 'value'], []);
        unset($c['key']);
    }

    public function testIteratorWithMultipleEntries()
    {
        $data = ['a' => 1, 'b' => 2, 'c' => 3];
        $c = new ResultContainer($data, []);

        $result = [];
        foreach ($c as $key => $value) {
            $result[$key] = $value;
        }

        $this->assertEquals($data, $result);
    }

    public function testEmptyContainer()
    {
        $c = new ResultContainer([], []);

        $this->assertEquals([], $c->getData());
        $this->assertEquals([], $c->getErrors());
        $this->assertFalse($c->hasErrors());
        $this->assertFalse(isset($c['anything']));
        $this->assertNull($c['anything']);
    }

    public function testContainerWithOnlyErrors()
    {
        $errors = ['err1' => 'error message 1', 'err2' => 'error message 2'];
        $c = new ResultContainer([], $errors);

        $this->assertEquals([], $c->getData());
        $this->assertTrue($c->hasErrors());
        $this->assertEquals($errors, $c->getErrors());
    }

    public function testContainerWithBothDataAndErrors()
    {
        $data = ['temp' => 25];
        $errors = ['pressure' => 'sensor error'];
        $c = new ResultContainer($data, $errors);

        $this->assertEquals($data, $c->getData());
        $this->assertEquals($errors, $c->getErrors());
        $this->assertTrue($c->hasErrors());
        $this->assertEquals(25, $c['temp']);
    }

    public function testOffsetExistsWithNumericKeys()
    {
        $c = new ResultContainer([0 => 'a', 1 => 'b', 2 => 'c'], []);

        $this->assertTrue(isset($c[0]));
        $this->assertTrue(isset($c[1]));
        $this->assertTrue(isset($c[2]));
        $this->assertFalse(isset($c[3]));
    }
}
