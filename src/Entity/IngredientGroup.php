<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'ingredientgroup')]
class IngredientGroup
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column, Assert\NotBlank, Assert\Length(max: 255)]
    public ?string $name = null;

    #[ORM\ManyToOne(inversedBy: 'ingredientGroups')]
    #[ORM\JoinColumn(name: 'recipie_id', referencedColumnName: 'id')]
    public ?Recipie $recipie = null;

    #[ORM\OneToMany(targetEntity: Ingredient::class, mappedBy: 'ingredientGroup', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC']), Assert\Valid]
    public Collection $ingredients;

    public function __construct()
    {
        $this->ingredients = new ArrayCollection();
    }

    public function addIngredient(Ingredient $item): void
    {
        $item->ingredientGroup = $this;
        $this->ingredients->add($item);
    }

    public function removeIngredient(Ingredient $item): void
    {
        $this->ingredients->removeElement($item);
    }
}
