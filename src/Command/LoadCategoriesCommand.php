<?php

namespace App\Command;

use App\Entity\Category;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

#[AsCommand('app:load-categories', 'Adds the default categories that are missing')]
class LoadCategoriesCommand
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function __invoke(): int
    {
        foreach (['Entrée', 'Plat principal', 'Dessert', 'Accompagnement', 'Amuse-gueule', 'Boisson', 'Confiserie', 'Sauce'] as $name) {
            if (!$this->em->getRepository(Category::class)->findOneBy(['name' => $name])) {
                $category = new Category();
                $category->name = $name;
                $this->em->persist($category);
            }
        }
        $this->em->flush();

        return Command::SUCCESS;
    }
}
