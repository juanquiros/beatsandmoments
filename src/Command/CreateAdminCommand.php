<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:create-admin', description: 'Crea un administrador o le cambia la contraseña')]
class CreateAdminCommand extends Command
{
    public const MIN_PASSWORD_LENGTH = 12;

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED, 'Correo con el que va a ingresar');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = strtolower(trim((string) $input->getArgument('email')));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 180) {
            $io->error('El correo no es válido.');

            return Command::FAILURE;
        }

        // Se pide por teclado para que no quede en el historial de la terminal.
        $password = (string) $io->askHidden(sprintf('Contraseña (mínimo %d caracteres)', self::MIN_PASSWORD_LENGTH));
        if (strlen($password) < self::MIN_PASSWORD_LENGTH) {
            $io->error('La contraseña es demasiado corta.');

            return Command::FAILURE;
        }

        if ($password !== $io->askHidden('Repetí la contraseña')) {
            $io->error('Las contraseñas no coinciden.');

            return Command::FAILURE;
        }

        $user = $this->userRepository->findOneBy(['email' => $email]) ?? (new User())->setEmail($email);
        $user
            ->setRoles(['ROLE_ADMIN'])
            ->setPassword($this->passwordHasher->hashPassword($user, $password))
            ->setResetToken(null)
            ->setResetRequestedAt(null);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success(sprintf('Listo: %s ya puede ingresar en /admin/login.', $email));

        return Command::SUCCESS;
    }
}
