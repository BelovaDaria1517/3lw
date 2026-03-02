<?php

namespace App\Command;

use App\Entity\User;
use Box\Spout\Reader\Common\Creator\ReaderEntityFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Logger\ConsoleLogger;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ImportUsersCommand extends Command
{
    protected static $defaultName = 'app:import-users';
    protected static $defaultDescription = 'Импорт пользователей из CSV файла';

    private EntityManagerInterface $entityManager;
    private ValidatorInterface $validator;
    private string $projectDir;

    public function __construct(
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
        string $projectDir
    ) {
        parent::__construct();
        $this->entityManager = $entityManager;
        $this->validator = $validator;
        $this->projectDir = $projectDir;
    }

    protected function configure(): void
    {
        $this
            ->addArgument('filename', InputArgument::REQUIRED, 'Имя CSV файла (должен находиться в src/Command/files/)')
            ->setHelp('Эта команда позволяет импортировать пользователей из CSV файла...');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $filename = $input->getArgument('filename');
        $filePath = $this->projectDir . '/src/Command/files/' . $filename;

        // Проверяем существует ли файл
        if (!file_exists($filePath)) {
            $output->writeln("<error>Файл не найден: {$filePath}</error>");
            return Command::FAILURE;
        }

        $logger = new ConsoleLogger($output);
        $reader = ReaderEntityFactory::createCSVReader();
        $reader->setFieldDelimiter(',');
        $reader->setFieldEnclosure('"');
        $reader->open($filePath);

        // Подсчитываем общее количество строк для прогресс-бара
        $totalRows = $this->countRows($filePath) - 1; // Вычитаем заголовок
        $progressBar = new ProgressBar($output, $totalRows);
        $progressBar->setFormat('verbose');
        $progressBar->start();

        $successCount = 0; // Счетчик успешно импортированных
        $errorCount = 0;   // Счетчик ошибок
        $isHeader = true;  // Флаг для пропуска заголовка

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                // Пропускаем строку с заголовками
                if ($isHeader) {
                    $isHeader = false;
                    continue;
                }

                $cells = $row->toArray();
                
                // Проверяем, что в строке достаточно колонок
                if (count($cells) < 5) {
                    $logger->error("Неверный формат строки: " . json_encode($cells));
                    $errorCount++;
                    $progressBar->advance();
                    continue;
                }

                // Извлекаем данные из ячеек
                $lastName = trim($cells[0] ?? '');    
                $firstName = trim($cells[1] ?? '');    
                $age = isset($cells[2]) ? (int)trim($cells[2]) : null; 
                $email = trim($cells[3] ?? '');        
                $status = trim($cells[4] ?? '');       

                // Валидация eмаел
                $emailErrors = $this->validator->validate($email, [
                    new Email(['message' => 'Email {{ value }} не является действительным.'])
                ]);

                if (count($emailErrors) > 0) {
                    $logger->error("Неверный email '{$email}': " . $emailErrors[0]->getMessage());
                    $errorCount++;
                    $progressBar->advance();
                    continue;
                }

                // Проверяем, существует ли пользователь с таким емаел
                $existingUser = $this->entityManager->getRepository(User::class)
                    ->findOneBy(['email' => $email]);

                if ($existingUser) {
                    $logger->warning("Пользователь с email '{$email}' уже существует, пропускаем");
                    $errorCount++;
                    $progressBar->advance();
                    continue;
                }

                try {
                    // Создаем нового пользователя
                    $user = new User();
                    $user->setLastName($lastName);
                    $user->setFirstName($firstName);
                    $user->setAge($age ?: null);
                    $user->setEmail($email);
                    $user->setStatus($status);

                    $this->entityManager->persist($user);
                    
                    // Сохраняем в базу каждые 20 записей для оптимизации
                    if ($successCount % 20 === 0) {
                        $this->entityManager->flush();
                    }
                    
                    $successCount++;
                } catch (\Exception $e) {
                    $logger->error("Ошибка при сохранении пользователя '{$email}': " . $e->getMessage());
                    $errorCount++;
                }

                $progressBar->advance();
            }
        }

        // Сохраняем оставшиеся записи
        $this->entityManager->flush();
        
        $reader->close();
        $progressBar->finish();

        // Выводим итоговую статистику
        $output->writeln('');
        $output->writeln("<info>Импорт завершен!</info>");
        $output->writeln("<info>Успешно импортировано: {$successCount}</info>");
        $output->writeln("<error>Ошибок: {$errorCount}</error>");

        return Command::SUCCESS;
    }

    /**
     * Подсчитывает количество строк в файле
     */
    private function countRows(string $filePath): int
    {
        $lineCount = 0;
        $handle = fopen($filePath, 'r');
        while (fgets($handle) !== false) {
            $lineCount++;
        }
        fclose($handle);
        return $lineCount;
    }
}