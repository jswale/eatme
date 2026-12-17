<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'stepgroup')]
class StepGroup
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column, Assert\NotBlank, Assert\Length(max: 255)]
    public ?string $name = null;

    #[ORM\ManyToOne(inversedBy: 'stepGroups')]
    #[ORM\JoinColumn(name: 'recipie_id', referencedColumnName: 'id')]
    public ?Recipie $recipie = null;

    #[ORM\OneToMany(targetEntity: Step::class, mappedBy: 'stepGroup', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC']), Assert\Valid]
    public Collection $steps;

    public function __construct()
    {
        $this->steps = new ArrayCollection();
    }

    public function addStep(Step $item): void
    {
        $item->stepGroup = $this;
        $this->steps->add($item);
    }

    public function removeStep(Step $item): void
    {
        $this->steps->removeElement($item);
    }
}
