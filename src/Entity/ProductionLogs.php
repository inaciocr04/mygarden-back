<?php

namespace App\Entity;

use App\Repository\ProductionLogsRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: ProductionLogsRepository::class)]
class ProductionLogs
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['production_log'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'productionLogs')]
    #[ORM\JoinColumn(name: 'garden_plant_id', referencedColumnName: 'id')]
    #[Groups(['production_log'])]
    private ?GardenPlants $garden_plant_id = null;

    #[ORM\Column]
    #[Groups(['production_log'])]
    private ?float $harvested_quantity = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Groups(['production_log'])]
    private ?\DateTime $date = null;

    #[ORM\Column]
    #[Groups(['production_log'])]
    private ?int $year = null;

    #[ORM\Column(length: 10, nullable: true)]
    #[Groups(['production_log'])]
    private ?string $unit = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups(['production_log'])]
    private ?string $notes = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    #[Groups(['production_log'])]
    private ?\DateTimeInterface $created_at = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    #[Groups(['production_log'])]
    private ?\DateTimeInterface $updated_at = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getGardenPlantId(): ?GardenPlants
    {
        return $this->garden_plant_id;
    }

    public function setGardenPlantId(?GardenPlants $garden_plant_id): static
    {
        $this->garden_plant_id = $garden_plant_id;

        return $this;
    }

    public function getHarvestedQuantity(): ?float
    {
        return $this->harvested_quantity;
    }

    public function setHarvestedQuantity(float $harvested_quantity): static
    {
        $this->harvested_quantity = $harvested_quantity;

        return $this;
    }

    public function getDate(): ?\DateTime
    {
        return $this->date;
    }

    public function setDate(\DateTime $date): static
    {
        $this->date = $date;
        // Définir automatiquement l'année à partir de la date
        if ($date) {
            $this->year = (int) $date->format('Y');
        }

        return $this;
    }

    public function getYear(): ?int
    {
        return $this->year;
    }

    public function setYear(?int $year): static
    {
        $this->year = $year;

        return $this;
    }

    public function getUnit(): ?string
    {
        return $this->unit;
    }

    public function setUnit(?string $unit): static
    {
        $this->unit = $unit;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(string $notes): static
    {
        $this->notes = $notes;

        return $this;
    }

    public function getCreatedAt(): ?\DateTime
    {
        return $this->created_at;
    }

    public function setCreatedAt(\DateTime $created_at): static
    {
        $this->created_at = $created_at;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTime
    {
        return $this->updated_at;
    }

    public function setUpdatedAt(?\DateTime $updated_at): static
    {
        $this->updated_at = $updated_at;

        return $this;
    }
}
