# Модуль 8. Восстановление алгоритма

**Сценарий:** Возврат книги библиотекарем.
**Исходный SHA:** [вставь свой SHA, который покажет команда ниже]

## Путь запроса

| Звено | Файл | Переменные и данные |
| :--- | :--- | :--- |
| Интерфейс | `templates/librarian.php` | Кнопка `return-btn`, атрибут `data-loan-id` (ID выдачи). |
| JS-обработчик | `public/assets/js/librarian.js` | Вызов `api()`, передача `loan_id`. |
| API | `public/api.php` | `case 'loan.return'`, вызов `$loanService->returnBook($loanId)`. |
| Бизнес-логика | `src/LoanService.php` | Метод `returnBook($loanId)`: проверки `if (!$loan)`, `if ($loan['returned_at'])`, расчет `$daysLate` и `$fine`. |

## Псевдокод алгоритма returnBook()

1. Читаем выдачу: `$loan = SELECT * FROM loans WHERE id = $loanId`
2. Если выдачи нет: `return ['ok' => false, 'message' => 'Выдача не найдена']`
3. Если `$loan['returned_at']` не пустой: `return ['ok' => false, 'message' => 'Книга уже возвращена']`
4. `$fine = 0;`
5. Если `today > $loan['due_at']` И `$user['category'] == 'student'`:
   - `$daysLate = разница в днях`
   - `$fine = $daysLate * 15`
6. `UPDATE loans SET returned_at = now, fine = $fine WHERE id = $loanId`
7. `UPDATE copies SET status = 'available' WHERE id = $loan['copy_id']`
8. `return ['ok' => true, 'message' => 'Книга возвращена', 'fine' => $fine]`

## Ссылки на диаграммы
- Блок-схема: `flowchart.png`
- UML-диаграмма: `sequence.png`