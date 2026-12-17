<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity]
#[ORM\Table(name: 'image')]
class Image
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column, Assert\NotBlank, Assert\Length(max: 255)]
    public ?string $name = null;

    #[ORM\Column(length: 50)]
    public ?string $extension = null;

    #[ORM\ManyToOne(inversedBy: 'images')]
    #[ORM\JoinColumn(name: 'recipie_id', referencedColumnName: 'id')]
    public ?Recipie $recipie = null;

    /** Checked on the content of the file: only real pictures may land under public/. */
    #[Assert\File(maxSize: '8M', mimeTypes: ['image/jpeg', 'image/png', 'image/gif', 'image/webp'])]
    public ?UploadedFile $file = null;

    public function getFilename(): string
    {
        return $this->id.'.'.$this->extension;
    }

    #[Assert\Callback]
    public function requireFileForNewImage(ExecutionContextInterface $context): void
    {
        if (null === $this->id && null === $this->file) {
            $context->buildViolation('This value should not be blank.')->setTranslationDomain('validators')->atPath('file')->addViolation();
        }
    }
}
