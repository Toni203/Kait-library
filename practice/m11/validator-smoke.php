<?php
require_once __DIR__ . '/../../src/bootstrap.php';

$results = [];

// Тест S01: Валидный email
$data1 = ['email' => 'reader@example.test'];
$v1 = new Validator($data1);
$v1->email('email');
$results[] = 'S01: ' . ($v1->fails() ? 'FAIL' : 'PASS (valid)');

// Тест S02: Пустое значение
$data2 = ['email' => ''];
$v2 = new Validator($data2);
$v2->required('email')->email('email');
$results[] = 'S02: ' . ($v2->fails() ? 'PASS (empty)' : 'FAIL');

// Тест S03: Неверный формат
$data3 = ['email' => 'reader'];
$v3 = new Validator($data3);
$v3->email('email');
$results[] = 'S03: ' . ($v3->fails() ? 'PASS (invalid_format)' : 'FAIL');

echo implode("\n", $results) . "\n";