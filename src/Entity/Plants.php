<?php

namespace App\Entity;

use App\Repository\PlantsRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;


#[ORM\Entity(repositoryClass: PlantsRepository::class)]
class Plants
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['plant', 'plant_type', 'admin'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['plant', 'plant_type', 'admin'])]
    private ?string $name = null;

    #[ORM\ManyToOne(inversedBy: 'plants')]
    #[ORM\JoinColumn(name: 'type_id', referencedColumnName: 'id')]
    #[Groups(['plant', 'plant_type', 'admin'])]
    private ?PlantTypes $type_id = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['plant', 'plant_type', 'admin'])]
    private ?float $get_time_plant = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    #[Groups(['plant', 'plant_type', 'admin'])]
    private ?\DateTimeInterface $created_at = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    #[Groups(['plant', 'plant_type', 'admin'])]
    private ?\DateTimeInterface $updated_at = null;

    /**
     * @var Collection<int, GardenPlants>
     */
    #[ORM\OneToMany(targetEntity: GardenPlants::class, mappedBy: 'plant_id')]
    private Collection $gardenPlants;

    #[ORM\Column]
    #[Groups(['plant', 'plant_type', 'admin'])]
    private ?float $width = null;

    #[ORM\Column]
    #[Groups(['plant', 'plant_type', 'admin'])]
    private ?float $height = null;

    #[ORM\Column]
    #[Groups(['plant', 'plant_type', 'admin'])]
    private ?float $spacing = null;

    #[ORM\Column(nullable: true)]
    private ?int $api_id = null;

    public function __construct()
    {
        $this->gardenPlants = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getTypeId(): ?PlantTypes
    {
        return $this->type_id;
    }

    public function setTypeId(?PlantTypes $type_id): static
    {
        $this->type_id = $type_id;

        return $this;
    }

    public function getGetTimePlant(): ?float
    {
        return $this->get_time_plant;
    }

    public function setGetTimePlant(float $get_time_plant): static
    {
        $this->get_time_plant = $get_time_plant;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->created_at;
    }

    public function setCreatedAt(?\DateTimeInterface $created_at): static
    {
        $this->created_at = $created_at;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updated_at;
    }

    public function setUpdatedAt(?\DateTimeInterface $updated_at): static
    {
        $this->updated_at = $updated_at;

        return $this;
    }

    /**
     * @return Collection<int, GardenPlants>
     */
    public function getGardenPlants(): Collection
    {
        return $this->gardenPlants;
    }

    public function addGardenPlant(GardenPlants $gardenPlant): static
    {
        if (!$this->gardenPlants->contains($gardenPlant)) {
            $this->gardenPlants->add($gardenPlant);
            $gardenPlant->setPlantId($this);
        }

        return $this;
    }

    public function removeGardenPlant(GardenPlants $gardenPlant): static
    {
        if ($this->gardenPlants->removeElement($gardenPlant)) {
            // set the owning side to null (unless already changed)
            if ($gardenPlant->getPlantId() === $this) {
                $gardenPlant->setPlantId(null);
            }
        }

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

    public function getHeight(): ?float
    {
        return $this->height;
    }

    public function setHeight(float $height): static
    {
        $this->height = $height;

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

    public function getApiId(): ?int
    {
        return $this->api_id;
    }

    public function setApiId(int $api_id): static
    {
        $this->api_id = $api_id;

        return $this;
    }
}
