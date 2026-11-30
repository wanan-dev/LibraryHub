<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\EntityFactory;
use App\Services\ConsoleLogger;
use App\Services\EntityService;
use App\Services\FileLogger;
use App\Tasks\Artist;
use App\Tasks\Genre;
use App\Tasks\Hierarchy\DepartmentHead;
use App\Tasks\Hierarchy\EnterpriseManager;
use App\Tasks\Hierarchy\WorkshopManager;
use App\Tasks\Worker;

require_once 'vendor/autoload.php';

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=UTF-8');
}

echo "LibraryHub — Лабораторна робота №4\nВаріант 17 (4, 1, 3)\n\n";
echo "Завдання 1–3. Абстракція, наслідування, JSON, Singleton та Factory\n";
$db1 = Database::getInstance();
$db2 = Database::getInstance();
echo 'Єдиний екземпляр БД: '.($db1 === $db2 ? 'так' : 'ні')."\n";
$factory = new EntityFactory;
$book = $factory->createEntity('book', [
    'id' => 1, 'isbn' => '978-0-13-235088-4', 'title' => 'Clean Code',
    'publication_year' => 2008, 'publisher_id' => 1, 'category_id' => 4,
    'total_copies' => 5, 'available_copies' => 3,
]);
$author = $factory->createEntity('author', [
    'id' => 2, 'name' => 'Robert C. Martin', 'biography' => 'Автор книг з програмування',
    'birth_year' => null, 'country' => 'США',
]);
echo $book->getDetails()."\n".$author->getDetails()."\n";
echo 'JSON: '.$book->exportToJson()."\n\n";

echo "Завдання 4–5. Dependency Injection та бізнес-логіка\n";
$service = new EntityService(new ConsoleLogger);
$service->calculatePenalty($book, 5, 2.50);
$service = new EntityService(new FileLogger);
$service->calculatePenalty($book, 5, 2.50);

echo "\nЗавдання 6. Варіант 17\n";
echo "Таблиця 4.2, задача 4. Artist та Genre\n";
$genre = new Genre([], 1, 'Rock');
$genre->addArtist(new Artist(1, 'Artist A', true, 2000));
$genre->addArtist(new Artist(2, 'Artist B', false, 2010));
echo 'Після додавання: '.count($genre->getArtists())."\n";
echo 'Пошук Artist A: '.($genre->searchArtist('Artist A')?->name ?? 'не знайдено')."\n";
$genre->removeArtist(2);
echo 'Після видалення Artist B: '.count($genre->getArtists())."\n";

echo "\nТаблиця 4.3, задача 1. Ієрархія працівників\n";
$workshop = new WorkshopManager(10000);
$department = new DepartmentHead(10000);
$enterprise = new EnterpriseManager(10000);
echo "Базова ставка робітника: 10000 грн\n";
echo 'Керівник цеху: '.$workshop->calculateSalary()." грн\n";
echo 'Начальник відділу: '.$department->calculateSalary()." грн\n";
echo 'Керівник підприємства: '.$enterprise->calculateSalary()." грн\n";

echo "\nТаблиця 4.4, задача 3. Worker\n";
$worker = new Worker(10000, 100, 200);
echo "Base = 10000, PCount = 100, PP = 200\n";
echo 'Зарплата: '.$worker->calculateSalary()." грн\n";
