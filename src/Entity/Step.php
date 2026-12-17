<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'step')]
class Step
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 2000), Assert\NotBlank, Assert\Length(max: 2000)]
    public ?string $description = null;

    #[ORM\ManyToOne(inversedBy: 'steps', cascade: ['persist'])]
    #[ORM\JoinColumn(name: 'stepGroup_id', referencedColumnName: 'id')]
    public ?StepGroup $stepGroup = null;
}
