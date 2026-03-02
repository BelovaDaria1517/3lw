<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class SearchUsersCommand extends Command
{
    protected static $defaultName = 'app:search-users';
    protected static $defaultDescription = 'Поиск пользователей с фильтрацией';

    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
    }

    protected function configure(): void
    {
        $this
            ->addOption('email', null, InputOption::VALUE_OPTIONAL, 'Фильтр по домену email (например, gmail.com)')
            ->addOption('active', null, InputOption::VALUE_OPTIONAL, 'Фильтр по статусу (1 - активен, 0 - не активен)')
            ->setHelp('Эта команда позволяет искать пользователей с опциональными фильтрами...');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Получаем значения фильтров из опций командной строки
        $emailFilter = $input->getOption('email');
        $activeFilter = $input->getOption('active');

        $queryBuilder = $this->entityManager->getRepository(User::class)
            ->createQueryBuilder('u');

        if ($emailFilter) {
            $queryBuilder->andWhere('u.email LIKE :email')
                ->setParameter('email', '%' . $emailFilter);
        }

        // Применяем фильтр по статусу активности
        if ($activeFilter !== null) {
            $status = $activeFilter === '1' ? 'Активен' : 'Не активен';
            $queryBuilder->andWhere('u.status = :status')
                ->setParameter('status', $status);
        }

        $users = $queryBuilder
            ->orderBy('u.lastName', 'ASC')
            ->addOrderBy('u.firstName', 'ASC')
            ->getQuery()
            ->getResult();

        // Проверяем, найдены ли пользователи
        if (empty($users)) {
            $output->writeln('<comment>Пользователи по заданным критериям не найдены.</comment>');
            return Command::SUCCESS;
        }

    
        $table = new Table($output);
        $table->setHeaders(['ID', 'Фамилия', 'Имя', 'Возраст', 'Email', 'Статус']);

        // Заполняем таблицу
        foreach ($users as $user) {
            $table->addRow([
                $user->getId(),
                $user->getLastName(),
                $user->getFirstName(),
                $user->getAge() ?? '-', // Если возраст не указан, ставим прочерк
                $user->getEmail(),
                $user->getStatus()
            ]);
        }


        $table->render();

        // Выводим общее количество найденных пользователей
        $output->writeln(sprintf('<info>Всего найдено пользователей: %d</info>', count($users)));

        return Command::SUCCESS;
    }
}