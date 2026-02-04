<?php

namespace App\Entity;

use App\Repository\GardensRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: GardensRepository::class)]
class Gardens
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['garden', 'admin'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'gardens')]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id')]
    #[Groups(['garden', 'admin'])]
    private ?User $user_id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['garden', 'admin'])]
    private ?string $name = null;

    #[ORM\Column]
    #[Groups(['garden', 'admin'])]
    private ?float $width = null;

    #[ORM\Column]
    #[Groups(['garden', 'admin'])]
    private ?float $height = null;

    #[ORM\Column]
    #[Groups(['garden', 'admin'])]
    private ?bool $status = null;

    #[ORM\Column]
    #[Groups(['garden', 'admin'])]
    private ?bool $is_default = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    #[Groups(['garden', 'admin'])]
    private ?\DateTimeInterface $created_at = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    #[Groups(['garden', 'admin'])]
    private ?\DateTimeInterface $updated_at = null;

    /**
     * @var Collection<int, GardenPlants>
     */
    #[ORM\OneToMany(targetEntity: GardenPlants::class, mappedBy: 'garden_id')]
    private Collection $gardenPlants;

    public function __construct()
    {
        $this->gardenPlants = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserId(): ?User
    {
        return $this->user_id;
    }

    public function setUserId(?User $user_id): static
    {
        $this->user_id = $user_id;

        return $this;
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

    public function isStatus(): ?bool
    {
        return $this->status;
    }

    public function setStatus(bool $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function isDefault(): ?bool
    {
        return $this->is_default;
    }

    public function setIsDefault(bool $is_default): static
    {
        $this->is_default = $is_default;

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
            $gardenPlant->setGardenId($this);
        }

        return $this;
    }

    public function removeGardenPlant(GardenPlants $gardenPlant): static
    {
        if ($this->gardenPlants->removeElement($gardenPlant)) {
            // set the owning side to null (unless already changed)
            if ($gardenPlant->getGardenId() === $this) {
                $gardenPlant->setGardenId(null);
            }
        }

        return $this;
    }
}
