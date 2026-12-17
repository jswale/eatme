<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'ingredient')]
class Ingredient
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column, Assert\NotBlank, Assert\Length(max: 255)]
    public ?string $name = null;

    #[ORM\Column(nullable: true), Assert\Length(max: 255)]
    public ?string $unit = null;

    #[ORM\Column, Assert\NotNull, Assert\PositiveOrZero]
    public ?float $quantity = null;

    /** Another recipe this ingredient is made from. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'ref_id', referencedColumnName: 'id', nullable: true)]
    public ?Recipie $ref = null;

    /** Unused, kept so that the schema of the existing database does not change. */
    #[ORM\OneToOne]
    #[ORM\JoinColumn(name: 'recipie_id', referencedColumnName: 'id')]
    public ?Recipie $recipie = null;

    #[ORM\ManyToOne(inversedBy: 'ingredients', cascade: ['persist'])]
    #[ORM\JoinColumn(name: 'ingredientGroup_id', referencedColumnName: 'id')]
    public ?IngredientGroup $ingredientGroup = null;
}
