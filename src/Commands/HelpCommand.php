<?php
declare(strict_types=1);


namespace Passafe\Commands;


use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;


#[AsCommand(name: 'help', description: 'Display list/help of available Commands')]
class HelpCommand extends Command
{
    protected function configure(): void
    {
        $this->addArgument('commands', InputArgument::OPTIONAL, 'The command to display help for');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $commandName = $input->getArgument('commands');

        if ($commandName) {
            $command = $this->getApplication()->find($commandName);
            $output->writeln($command->getHelp() ?: 'No additional help available for this command.');
        } else {
            $output->writeln("Available Commands:");
            foreach ($this->getApplication()->all() as $name => $command) {
                $output->writeln(sprintf("  <info>%s</info>: %s", $name, $command->getDescription()));
            }
            $output->writeln("\nUse 'help [command]' to get more information about a specific command.");
        }

        return Command::SUCCESS;
    }
}
