<?php

namespace App\Tests\Service;

use App\Entity\Gardens;
use App\Entity\Plants;
use App\Repository\GardenPlantsRepository;
use App\Service\GardenPlantService;
use PHPUnit\Framework\TestCase;

class GardenPlantServiceTest extends TestCase
{
    private GardenPlantService $service;

    protected function setUp(): void
    {
        $repository = $this->createMock(GardenPlantsRepository::class);
        $this->service = new GardenPlantService($repository);
    }

    public function testCalculateExpectedHarvestAddsDaysCorrectly(): void
    {
        $plantedOn = new \DateTime('2025-01-01');
        $daysToHarvest = 90.0;

        $result = $this->service->calculateExpectedHarvest($plantedOn, $daysToHarvest);

        $this->assertInstanceOf(\DateTime::class, $result);
        $this->assertSame('2025-04-01', $result->format('Y-m-d'));
    }

    public function testCalculateExpectedHarvestWithZeroDays(): void
    {
        $plantedOn = new \DateTime('2025-06-15');
        $result = $this->service->calculateExpectedHarvest($plantedOn, 0.0);

        $this->assertInstanceOf(\DateTime::class, $result);
        $this->assertSame('2025-06-15', $result->format('Y-m-d'));
    }

    public function testCalculateFinalDimensionsUsesPlantDefaultsWhenNoCustomValues(): void
    {
        $plant = new Plants();
        $plant->setWidth(2.0);
        $plant->setHeight(1.5);
        $plant->setSpacing(0.5);

        $result = $this->service->calculateFinalDimensions($plant);

        $this->assertSame(2.0, $result['length']);
        $this->assertSame(2.0, $result['width']);
        $this->assertSame(0.5, $result['spacing']);
        $this->assertSame(1.5, $result['height']);
    }

    public function testCalculateFinalDimensionsUsesCustomValuesWhenProvided(): void
    {
        $plant = new Plants();
        $plant->setWidth(2.0);
        $plant->setHeight(1.0);
        $plant->setSpacing(2.0);

        $result = $this->service->calculateFinalDimensions(
            $plant,
            3.0,
            4.0,
            1.0,
            2.0
        );

        $this->assertSame(3.0, $result['length']);
        $this->assertSame(4.0, $result['width']);
        $this->assertSame(1.0, $result['spacing']);
        $this->assertSame(2.0, $result['height']);
    }

    public function testValidatePositionInGardenReturnsNullWhenPositionIsValid(): void
    {
        $garden = new Gardens();
        $garden->setWidth(10.0);
        $garden->setHeight(10.0);

        $result = $this->service->validatePositionInGarden($garden, 5.0, 5.0, 2.0, 2.0);

        $this->assertNull($result);
    }

    public function testValidatePositionInGardenReturnsErrorWhenPositionExceedsRightBound(): void
    {
        $garden = new Gardens();
        $garden->setWidth(10.0);
        $garden->setHeight(10.0);

        $result = $this->service->validatePositionInGarden($garden, 9.5, 5.0, 2.0, 2.0);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('error', $result);
        $this->assertSame('Position invalide', $result['error']);
    }

    public function testValidatePositionInGardenReturnsErrorWhenPositionExceedsBottomBound(): void
    {
        $garden = new Gardens();
        $garden->setWidth(10.0);
        $garden->setHeight(10.0);

        $result = $this->service->validatePositionInGarden($garden, 5.0, 9.5, 2.0, 2.0);

        $this->assertIsArray($result);
        $this->assertSame('Position invalide', $result['error']);
    }

    public function testValidatePositionInGardenReturnsErrorWhenLeftBoundNegative(): void
    {
        $garden = new Gardens();
        $garden->setWidth(10.0);
        $garden->setHeight(10.0);

        $result = $this->service->validatePositionInGarden($garden, 0.5, 5.0, 2.0, 2.0);

        $this->assertIsArray($result);
        $this->assertSame('Position invalide', $result['error']);
    }
}
