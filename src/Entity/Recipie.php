<?php

namespace App\Entity;

use App\Repository\RecipieRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Table and column names are those of the former site: existing data is used as is. */
#[ORM\Entity(repositoryClass: RecipieRepository::class)]
#[ORM\Table(name: 'recipie')]
class Recipie
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column, Assert\NotBlank, Assert\Length(max: 255)]
    public ?string $name = null;

    /** Name kept when the account of the author is deleted. */
    #[ORM\Column(nullable: true)]
    public ?string $author = null;

    #[ORM\Column(nullable: true), Assert\Length(max: 255)]
    public ?string $quantity = null;

    #[ORM\Column(length: 2000, nullable: true), Assert\Length(max: 2000)]
    public ?string $description = null;

    /** Total time, in minutes. */
    #[ORM\Column(nullable: true), Assert\PositiveOrZero]
    public ?int $duration = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    public \DateTime $createDate;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    public ?\DateTime $updateDate = null;

    #[ORM\ManyToOne, Assert\NotNull]
    public ?Category $category = null;

    #[ORM\ManyToOne]
    public ?User $user = null;

    #[ORM\ManyToMany(targetEntity: Tag::class, cascade: ['persist'])]
    #[ORM\JoinTable(name: 'recipie_tags')]
    #[ORM\JoinColumn(name: 'recipie_id', referencedColumnName: 'id')]
    #[ORM\InverseJoinColumn(name: 'tag_id', referencedColumnName: 'id')]
    public Collection $tags;

    #[ORM\OneToMany(targetEntity: Timer::class, mappedBy: 'recipie', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC']), Assert\Valid]
    public Collection $timers;

    #[ORM\OneToMany(targetEntity: Image::class, mappedBy: 'recipie', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC']), Assert\Valid]
    public Collection $images;

    #[ORM\OneToMany(targetEntity: IngredientGroup::class, mappedBy: 'recipie', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC']), Assert\Valid]
    public Collection $ingredientGroups;

    #[ORM\OneToMany(targetEntity: StepGroup::class, mappedBy: 'recipie', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC']), Assert\Valid]
    public Collection $stepGroups;

    /** Users who keep this recipe among their favourites. */
    #[ORM\ManyToMany(targetEntity: User::class)]
    #[ORM\JoinTable(name: 'favorite')]
    #[ORM\JoinColumn(name: 'recipie_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'user_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    public Collection $fans;

    public function __construct()
    {
        $this->createDate = new \DateTime();
        $this->tags = new ArrayCollection();
        $this->fans = new ArrayCollection();
        $this->timers = new ArrayCollection();
        $this->images = new ArrayCollection();
        $this->ingredientGroups = new ArrayCollection();
        $this->stepGroups = new ArrayCollection();
    }

    public function getCleanName(): string
    {
        // never empty: the URL of the recipe needs it
        return str_replace([' ', '/', "'", '"', '&'], ['-', '-', '', '', ''], (string) $this->name) ?: 'recette';
    }

    public function addTag(Tag $tag): void
    {
        if (!$this->tags->contains($tag)) {
            $this->tags->add($tag);
        }
    }

    public function removeTag(Tag $tag): void
    {
        $this->tags->removeElement($tag);
    }

    public function addTimer(Timer $timer): void
    {
        $timer->recipie = $this;
        $this->timers->add($timer);
    }

    public function removeTimer(Timer $timer): void
    {
        $this->timers->removeElement($timer);
    }

    public function addImage(Image $image): void
    {
        $image->recipie = $this;
        $this->images->add($image);
    }

    public function removeImage(Image $image): void
    {
        $this->images->removeElement($image);
    }

    public function addIngredientGroup(IngredientGroup $group): void
    {
        $group->recipie = $this;
        $this->ingredientGroups->add($group);
    }

    public function removeIngredientGroup(IngredientGroup $group): void
    {
        $this->ingredientGroups->removeElement($group);
    }

    public function addStepGroup(StepGroup $group): void
    {
        $group->recipie = $this;
        $this->stepGroups->add($group);
    }

    public function removeStepGroup(StepGroup $group): void
    {
        $this->stepGroups->removeElement($group);
    }
}
