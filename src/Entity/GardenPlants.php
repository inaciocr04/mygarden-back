<?php

namespace App\Entity;

use App\Repository\GardenPlantsRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: GardenPlantsRepository::class)]
class GardenPlants
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['garden_plant'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'gardenPlants')]
    #[ORM\JoinColumn(name: 'garden_id', referencedColumnName: 'id')]
    #[Groups(['garden_plant'])]
    private ?Gardens $garden_id = null;

    #[ORM\ManyToOne(inversedBy: 'gardenPlants')]
    #[ORM\JoinColumn(name: 'plant_id', referencedColumnName: 'id')]
    #[Groups(['garden_plant'])]
    private ?Plants $plant_id = null;

    #[ORM\Column]
    #[Groups(['garden_plant'])]
    private ?float $pos_x = null;

    #[ORM\Column]
    #[Groups(['garden_plant'])]
    private ?float $pos_y = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    #[Groups(['garden_plant'])]
    private ?\DateTime $planted_on = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    #[Groups(['garden_plant'])]
    private ?\DateTime $expected_harvest = null;

    #[ORM\ManyToOne(inversedBy: 'gardenPlants')]
    #[ORM\JoinColumn(name: 'status_id', referencedColumnName: 'id')]
    #[Groups(['garden_plant'])]
    private ?Statuses $status_id = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['garden_plant'])]
    private ?string $notes = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $created_at = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $updated_at = null;

    /**
     * @var Collection<int, ProductionLogs>
     */
    #[ORM\OneToMany(targetEntity: ProductionLogs::class, mappedBy: 'garden_plant_id')]
    private Collection $productionLogs;

    #[ORM\Column(nullable: true)]
    #[Groups(['garden_plant'])]
    private ?float $length = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['garden_plant'])]
    private ?float $width = null;

    #[ORM\Column]
    #[Groups(['garden_plant'])]
    private ?float $spacing = null;

    #[ORM\Column]
    #[Groups(['garden_plant'])]
    private ?float $height = null;

    public function __construct()
    {
        $this->productionLogs = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getGardenId(): ?Gardens
    {
        return $this->garden_id;
    }

    public function setGardenId(?Gardens $garden_id): static
    {
        $this->garden_id = $garden_id;

        return $this;
    }

    public function getPlantId(): ?Plants
    {
        return $this->plant_id;
    }

    public function setPlantId(?Plants $plant_id): static
    {
        $this->plant_id = $plant_id;

        return $this;
    }

    public function getPosX(): ?float
    {
        return $this->pos_x;
    }

    public function setPosX(float $pos_x): static
    {
        $this->pos_x = $pos_x;

        return $this;
    }

    public function getPosY(): ?float
    {
        return $this->pos_y;
    }

    public function setPosY(float $pos_y): static
    {
        $this->pos_y = $pos_y;

        return $this;
    }

    public function getPlantedOn(): ?\DateTime
    {
        return $this->planted_on;
    }

    public function setPlantedOn(\DateTime $planted_on): static
    {
        $this->planted_on = $planted_on;

        return $this;
    }

    public function getExpectedHarvest(): ?\DateTime
    {
        return $this->expected_harvest;
    }

    public function setExpectedHarvest(\DateTime $expected_harvest): static
    {
        $this->expected_harvest = $expected_harvest;

        return $this;
    }

    public function getStatusId(): ?Statuses
    {
        return $this->status_id;
    }

    public function setStatusId(?Statuses $status_id): static
    {
        $this->status_id = $status_id;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): static
    {
        $this->notes = $notes;

        return $this;
    }

    public function getCreatedAt(): ?\DateTime
    {
        return $this->created_at;
    }

    public function setCreatedAt(?\DateTime $created_at): static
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

    /**
     * @return Collection<int, ProductionLogs>
     */
    public function getProductionLogs(): Collection
    {
        return $this->productionLogs;
    }

    public function addProductionLog(ProductionLogs $productionLog): static
    {
        if (!$this->productionLogs->contains($productionLog)) {
            $this->productionLogs->add($productionLog);
            $productionLog->setGardenPlantId($this);
        }

        return $this;
    }

    public function removeProductionLog(ProductionLogs $productionLog): static
    {
        if ($this->productionLogs->removeElement($productionLog)) {
            // set the owning side to null (unless already changed)
            if ($productionLog->getGardenPlantId() === $this) {
                $productionLog->setGardenPlantId(null);
            }
        }

        return $this;
    }

    public function getLength(): ?float
    {
        return $this->length;
    }

    public function setLength(float $length): static
    {
        $this->length = $length;

        return $this;
    }

    public function getWidth(): ?float
    {
        return $this->width;
    }

    public function setWidth(float $width): static
    {
        $this->width = $width;

        return $this;
    }

    public function getSpacing(): ?float
    {
        return $this->spacing;
    }

    public function setSpacing(float $spacing): static
    {
        $this->spacing = $spacing;

        return $this;
    }

    public function getHeight(): ?float
    {
        return $this->height;
    }

    public function setHeight(float $height): static
    {
        $this->height = $height;

        return $this;
    }
}
