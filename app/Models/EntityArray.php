<?php

$categories = ['Fantasy', 'History', 'Detective', 'Science', 'Poetry'];
sort($categories);

$book = [
    'isbn' => '978-0-13-235088-4',
    'title' => 'Clean Code',
    'publication_year' => 2008,
    'publisher_id' => 1,
    'category_id' => 4,
    'total_copies' => 5,
    'available_copies' => 3,
];
?>
<h2>Завдання 1. Масиви</h2>
<h3>Категорії книг (відсортований індексний масив)</h3>
<ul>
    <?php foreach ($categories as $category) { ?>
        <li><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></li>
    <?php } ?>
</ul>
<h3>Книга (асоціативний масив Book)</h3>
<ul>
    <?php foreach ($book as $key => $value) { ?>
        <li><?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?></li>
    <?php } ?>
</ul>
