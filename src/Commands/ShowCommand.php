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


#[AsCommand(name: 'show', description: 'Zeige einen gespeicherten Eintrag an (fragt Master-Passwort ab)')]
class ShowCommand extends Command
{
    protected function configure(): void
    {
        $this->addArgument('name', InputArgument::REQUIRED, 'Name des Eintrags')
            ->addArgument('path', InputArgument::OPTIONAL, 'Vault-Pfad (optional)');
    }


    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $name = (string)$input->getArgument('name');
        $path = $input->getArgument('path');
        $vault = new Vault(is_string($path) ? $path : null);


        if (!$vault->exists()) {
            $output->writeln('<error>Vault existiert nicht. Bitte zuerst "init" ausführen.</error>');
            return Command::FAILURE;
        }


        $helper = $this->getHelper('question');
        $qMaster = new Question('Master-Passwort: ');
        $qMaster->setHidden(true)->setHiddenFallback(false);
        $master = (string)$helper->ask($input, $output, $qMaster);


        try {
            $data = $vault->load($master);
        } catch (\Throwable $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }


        $entries = $data['entries'] ?? [];
        if (!array_key_exists($name, $entries)) {
            $output->writeln('<comment>Kein Eintrag gefunden:</comment> ' . $name);
            return Command::SUCCESS;
        }


        $entry = $entries[$name];
    }
}
