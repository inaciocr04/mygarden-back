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

    public function testGardenStatusAndIsDefaultCanBeSetAndRetrieved(): void
    {
        $garden = new Gardens();
        $garden->setStatus(true);
        $garden->setIsDefault(false);

        $this->assertTrue($garden->isStatus());
        $this->assertFalse($garden->isDefault());
    }

    public function testSettersReturnSelfForFluentInterface(): void
    {
        $garden = new Gardens();
        $result = $garden->setName('Test')->setWidth(5.0)->setHeight(3.0);

        $this->assertSame($garden, $result);
        $this->assertSame('Test', $garden->getName());
        $this->assertSame(5.0, $garden->getWidth());
        $this->assertSame(3.0, $garden->getHeight());
    }

    public function testNewGardenHasEmptyGardenPlantsCollection(): void
    {
        $garden = new Gardens();

        $this->assertCount(0, $garden->getGardenPlants());
    }

    public function testGardenIdIsNullBeforePersist(): void
    {
        $garden = new Gardens();

        $this->assertNull($garden->getId());
    }
}
