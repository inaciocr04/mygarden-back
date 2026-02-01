<?php

namespace App\Entity;

use App\Repository\StatusesRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: StatusesRepository::class)]
class Statuses
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['garden_plant', 'admin'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['garden_plant', 'admin'])]
    private ?string $name = null;

    /**
     * @var Collection<int, GardenPlants>
     */
    #[ORM\OneToMany(targetEntity: GardenPlants::class, mappedBy: 'status_id')]
    private Collection $gardenPlants;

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
            $gardenPlant->setStatusId($this);
        }

        return $this;
    }

    public function removeGardenPlant(GardenPlants $gardenPlant): static
    {
        if ($this->gardenPlants->removeElement($gardenPlant)) {
            // set the owning side to null (unless already changed)
            if ($gardenPlant->getStatusId() === $this) {
                $gardenPlant->setStatusId(null);
            }
        }

        return $this;
    }
}
