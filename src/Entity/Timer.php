<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'timer')]
class Timer
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column, Assert\NotBlank, Assert\Length(max: 255)]
    public ?string $name = null;

    #[ORM\Column, Assert\NotBlank, Assert\Length(max: 255)]
    public ?string $value = null;

    #[ORM\ManyToOne(inversedBy: 'timers')]
    #[ORM\JoinColumn(name: 'recipie_id', referencedColumnName: 'id')]
    public ?Recipie $recipie = null;
}
