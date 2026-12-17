<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\LegacyPasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'user')]
#[UniqueEntity('username')]
class User implements UserInterface, LegacyPasswordAuthenticatedUserInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(unique: true), Assert\NotBlank, Assert\Length(max: 255)]
    public ?string $username = null;

    #[ORM\Column, Assert\NotBlank, Assert\Length(max: 255)]
    public ?string $name = null;

    #[ORM\Column]
    public string $password = '';

    /** Only used by the hashes of the former site, emptied once a password is rehashed. */
    #[ORM\Column]
    public string $salt = '';

    #[ORM\Column]
    public bool $admin = false;

    public function getUserIdentifier(): string
    {
        return (string) $this->username;
    }

    public function getRoles(): array
    {
        return $this->admin ? ['ROLE_ADMIN', 'ROLE_USER'] : ['ROLE_USER'];
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function getSalt(): ?string
    {
        return $this->salt ?: null;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
    }
}
