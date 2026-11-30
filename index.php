<?php

declare(strict_types=1);
use Faker\Factory;

require_once 'vendor/autoload.php';
require_once __DIR__.'/app/Services/EntityService.php';
require_once __DIR__.'/app/Services/DataProcessor.php';

$faker = Factory::create();
$years = [];

for ($i = 0; $i < 10; $i++) {
    $years[] = $faker->numberBetween(1990, 2026);
}

$minYear = 2010;
$filteredYears = array_filter($years, function (int $year) use ($minYear): bool {
    return $year > $minYear;
});
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>LibraryHub — Лабораторна робота №3</title>
</head>
<body>
    <h1>LibraryHub — Лабораторна робота №3</h1>
    <p>Варіант 17</p>
    <?php require __DIR__.'/app/Models/EntityArray.php'; ?>

    <h2>Завдання 2. Користувацькі функції</h2>
    <p>Прострочення: 5 днів, ставка: 2,50 грн/день.</p>
    <p>Штраф: <?= number_format(calculatePenalty(5, 2.50), 2) ?> грн</p>

    <h2>Завдання 3. Faker та замикання</h2>
    <p>Випадкові роки видання: <?= implode(', ', $years) ?></p>
    <p>Роки видання після <?= $minYear ?>: <?= implode(', ', $filteredYears) ?></p>

    <h2>Завдання 4. Обробка винятків</h2>
    <p>Спроба застосувати знижку 150% до ціни 1000 грн.</p>
    <?php
    try {
        echo '<p>'.applyDiscount(1000, 150).'</p>';
    } catch (Exception $e) {
        echo '<p>Помилка: '.htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8').'</p>';
    } finally {
        echo '<p>Завершення спроби розрахунку.</p>';
    }
?>

    <h2>Завдання 5. Варіант 17 (7, 4, 7)</h2>
    <?php
$number = 1234076;
$sentence = 'Читач обирає цікаву книгу';
$mixed = 'a3b1c9d2';
?>
    <h3>Таблиця 3.2, задача 7. Мінімальна цифра</h3>
    <p>Число: <?= $number ?>; результат: <?= minDigit($number) ?></p>
    <h3>Таблиця 3.3, задача 4. Обмін першого та останнього слова</h3>
    <p>Рядок: <?= htmlspecialchars($sentence, ENT_QUOTES, 'UTF-8') ?></p>
    <p>Результат: <?= htmlspecialchars(swapFirstLastWords($sentence), ENT_QUOTES, 'UTF-8') ?></p>
    <h3>Таблиця 3.4, задача 7. Цифри перед літерами</h3>
    <p>Рядок: <?= htmlspecialchars($mixed, ENT_QUOTES, 'UTF-8') ?>; результат: <?= htmlspecialchars(digitsBeforeLetters($mixed), ENT_QUOTES, 'UTF-8') ?></p>
</body>
</html>
