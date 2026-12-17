<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand('app:create-admin', 'Creates an administrator account')]
class CreateAdminCommand
{
    public function __construct(private EntityManagerInterface $em, private UserPasswordHasherInterface $hasher)
    {
    }

    public function __invoke(SymfonyStyle $io, #[Argument] string $username = 'admin'): int
    {
        if ($this->em->getRepository(User::class)->findOneBy(['username' => $username])) {
            $io->error('This user already exists.');

            return Command::FAILURE;
        }
        // asked rather than given a default, which nobody would change
        $password = (string) $io->askHidden('Password');
        if (mb_strlen($password) < 8) {
            $io->error('8 characters at least.');

            return Command::FAILURE;
        }

        $user = new User();
        $user->username = $user->name = $username;
        $user->admin = true;
        $user->password = $this->hasher->hashPassword($user, $password);
        $this->em->persist($user);
        $this->em->flush();
        $io->success('Administrator created.');

        return Command::SUCCESS;
    }
}
