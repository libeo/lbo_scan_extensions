<?php

namespace Libeo\LboScanExtensions\Command;

use Libeo\LboScanExtensions\Request\ScanRequest;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Helper\Table;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Install\Controller\UpgradeController;

class ScanExtensionsCommand extends Command
{
    protected function configure(): void
    {
        $this->setDescription('Scan extensions using TYPO3 ExtensionScanner');
        $this->addArgument(
            'extension',
            InputArgument::OPTIONAL,
            'The extension key to scan (if not provided, scans all extensions)'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $extensionKey = $input->getArgument('extension');

        try {
            $io->writeln('<info>Starting extension scanner...</info>');

            $upgradeController = GeneralUtility::makeInstance(UpgradeController::class);

            // Create a request to get the list of files
            $request = new ScanRequest([
                'install' => [
                    'extension' => $extensionKey
                ]
            ]);

            $response = $upgradeController->extensionScannerFilesAction($request);
            $files = json_decode($response->getBody()->getContents(), true);
            $allMatches = [];

            if ($files && isset($files['files'])) {
                $io->writeln('<info>Found ' . count($files['files']) . ' PHP files to scan</info>');
                $io->newLine();

                foreach($files['files'] as $file) {
                    // Create a request for each file scan
                    $fileRequest = new ScanRequest([
                        'install' => [
                            'extension' => $extensionKey,
                            'file' => $file
                        ]
                    ]);
                    $response = $upgradeController->extensionScannerScanFileAction($fileRequest);
                    $matches = json_decode($response->getBody()->getContents(), true);

                    if ($matches && isset($matches['matches']) && count($matches['matches']) > 0) {
                        $io->writeln('<comment>File: ' . $file . ' - Found ' . count($matches['matches']) . ' issue(s)</comment>');

                        foreach($matches['matches'] as $match) {
                            $explanations = array_map(fn($restFile) => $restFile['content'] ?? '', $match['restFiles'] ?? []);
                            $warning = [
                                'message' => $match['message'],
                                'file' => $file,
                                'line' => $match['line'],
                                'indicator' => $match['indicator'],
                                'explanation' => implode("\n", $explanations),
                            ];
                            $allMatches[] = $warning;
                        }
                    }
                }
            } else {
                $io->writeln('<info>No PHP files found to scan</info>');
            }

            $io->newLine();
            if (count($allMatches) > 0) {
                $io->warning('Found ' . count($allMatches) . ' total issue(s)');
                $io->writeln('<info>Full report:</info>');
                $io->newLine();

                $isVerbose = $input->getOption('verbose');

                if ($isVerbose) {
                    $this->displayCardsVerbose($io, $allMatches);
                } else {
                    $this->displayTableNormal($output, $allMatches);
                }
            } else {
                $io->success('No issues found!');
            }

            $io->newLine();
            $io->writeln('<info>Extension scanner completed successfully.</info>');

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Error running extension scanner: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }

    private function displayCardsVerbose(SymfonyStyle $io, array $allMatches): void
    {
        foreach ($allMatches as $index => $match) {
            $io->writeln('<fg=cyan>━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━</>');
            $io->writeln('<fg=cyan>Issue #' . ($index + 1) . '</>');
            $io->writeln('<fg=cyan>━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━</>');
            $io->writeln('<info>File:</info>       ' . $match['file']);
            $io->writeln('<info>Line:</info>       ' . $match['line']);
            $io->writeln('<info>Indicator:</info>  ' . $match['indicator']);
            $io->writeln('<info>Message:</info>    ' . $match['message']);
            $io->newLine();
            $io->writeln('<info>Explanation:</info>');
            $io->writeln($match['explanation'] ?: 'No explanation available');
            $io->newLine();
        }
    }

    private function displayTableNormal(OutputInterface $output, array $allMatches): void
    {
        $table = new Table($output);
        $table->setHeaders(['File', 'Line', 'Indicator', 'Message']);

        $rows = array_map(fn($match) => [
            $match['file'],
            $match['line'],
            $match['indicator'],
            $match['message']
        ], $allMatches);

        $table->setRows($rows);
        $table->render();
    }
}
