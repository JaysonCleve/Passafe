<?php
declare(strict_types=1);


namespace Passafe\Commands;


use Passafe\Vault;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;


#[AsCommand(name: 'init', description: 'Initialise a new encrypted vault')]
class InitCommand extends Command
{
    protected function configure(): void
    {
        $this->addArgument('path', InputArgument::OPTIONAL, 'Pfad zur Vault-Datei (optional)');
        $this->setHelp(
            'The init command creates a new encrypted vault file under ~/.passafe.
It will ask you for a master password to encrypt the vault REMEMBER IT.
The master password will not be stored anywhere and cannot be recovered.
The master password is required to use all the other commands.'
        );
    }


    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $path = $input->getArgument('path');
        $vault = new Vault(is_string($path) ? $path : null);


        $helper = $this->getHelper('question');
        $q1 = new Question('Master-Passwort: ');
        $q1->setHidden(true)->setHiddenFallback(false);
        $q2 = new Question('Master-Passwort (wiederholen): ');
        $q2->setHidden(true)->setHiddenFallback(false);


        $pw1 = (string)$helper->ask($input, $output, $q1);
        $pw2 = (string)$helper->ask($input, $output, $q2);
        if ($pw1 === '' || $pw1 !== $pw2) {
            $output->writeln('<error>Passwörter leer oder stimmen nicht überein.</error>');
            return Command::FAILURE;
        }


        try {
            $vault->init($pw1);
        } catch (\Throwable $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }


        $output->writeln('<info>Vault erstellt:</info> ' . $vault->getPath());
        return Command::SUCCESS;
    }
}
