<?php

namespace App\Tests\Entity;

use App\Entity\Gardens;
use PHPUnit\Framework\TestCase;

class GardensTest extends TestCase
{
    public function testGardenNameCanBeSetAndRetrieved(): void
    {
        $garden = new Gardens();
        $garden->setName('Mon potager');

        $this->assertSame('Mon potager', $garden->getName());
    }

    public function testGardenDimensionsCanBeSetAndRetrieved(): void
    {
        $garden = new Gardens();
        $garden->setWidth(10.5);
        $garden->setHeight(8.0);

        $this->assertSame(10.5, $garden->getWidth());
        $this->assertSame(8.0, $garden->getHeight());
    }

}
