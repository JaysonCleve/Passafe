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


#[AsCommand(name: 'add', description: 'Füge einen neuen Eintrag (Service) hinzu')]
class AddCommand extends Command
{
    protected function configure(): void
    {
        $this->addArgument('name', InputArgument::REQUIRED, 'Name des Eintrags (z. B. github)')
            ->addArgument('user', InputArgument::OPTIONAL, 'Benutzername (optional)')
            ->addArgument('path', InputArgument::OPTIONAL, 'Vault-Pfad (optional)');
    }
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $name = (string)$input->getArgument('name');
        $user = $input->getArgument('user');
        $path = $input->getArgument('path');

        if ($name === '') {
            $output->writeln('<error>Name (Service) ist erforderlich.</error>');
            return Command::FAILURE;
        }

        $vault = new Vault(is_string($path) ? $path : null);

        if (!$vault->exists()) {
            $output->writeln('<error>Vault existiert nicht. Bitte zuerst "init" ausführen.</error>');
            return Command::FAILURE;
        }

        $helper = $this->getHelper('question');

        // Master-Passwort abfragen
        $qMaster = new Question('Master-Passwort: ');
        $qMaster->setHidden(true)->setHiddenFallback(false);
        $master = (string)$helper->ask($input, $output, $qMaster);

        if ($master === '') {
            $output->writeln('<error>Master-Passwort darf nicht leer sein.</error>');
            return Command::FAILURE;
        }

        // Service-Passwort abfragen
        $qPw = new Question('Passwort für "' . $name . '": ');
        $qPw->setHidden(true)->setHiddenFallback(false);
        $servicePassword = (string)$helper->ask($input, $output, $qPw);

        if ($servicePassword === '') {
            $output->writeln('<error>Service-Passwort darf nicht leer sein.</error>');
            return Command::FAILURE;
        }

        // Vault laden
        try {
            $data = $vault->load($master);
        } catch (\Throwable $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }

        // Struktur sicherstellen und Eintrag setzen
        $data['version'] = $data['version'] ?? Vault::VERSION;
        $data['entries'] = $data['entries'] ?? [];
        $data['entries'][$name] = [
            'user' => is_string($user) ? $user : null,
            'password' => $servicePassword,
        ];

        // Speichern
        try {
            $vault->save($master, $data);
        } catch (\Throwable $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }

        $output->writeln('<info>Eintrag gespeichert:</info> ' . $name);
        return Command::SUCCESS; // <— wichtig: immer mit int beenden
    }

}
