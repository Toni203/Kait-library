<?php

class ReportService
{
    const FINE_PER_DAY = 15;

    /**
     * Список должников: читатели с просроченными книгами и суммой штрафа.
     */
    public static function debtors()
    {
        $result = [];
        $users = Database::fetchAll("SELECT * FROM users WHERE role = 'reader' ORDER BY full_name");
        
        foreach ($users as $user) {
            // ОПТИМИЗАЦИЯ: Один запрос с JOIN вместо отдельных запросов в цикле
            $loans = Database::fetchAll(
                'SELECT l.*, c.inventory_number, b.title 
                 FROM loans l
                 JOIN copies c ON c.id = l.copy_id
                 JOIN books b ON b.id = c.book_id
                 WHERE l.user_id = ? AND l.returned_at IS NULL AND l.due_at < NOW()',
                [$user['id']]
            );

            $overdueBooks = [];
            $totalFine = 0;

            foreach ($loans as $loan) {
                $daysLate = floor((strtotime(date('Y-m-d')) - strtotime($loan['due_at'])) / 86400);
                
                // ИСПРАВЛЕНИЕ: Используем константу вместо магического числа 15
                $fine = self::calculateFine($user['category'], $daysLate);
                $totalFine += $fine;

                $overdueBooks[] = [
                    'title' => $loan['title'],
                    'inventory_number' => $loan['inventory_number'],
                    'due_at' => $loan['due_at'],
                    'days_late' => $daysLate,
                    'fine' => $fine,
                ];
            }

            if (count($overdueBooks) > 0) {
                $result[] = [
                    'user' => $user,
                    'books' => $overdueBooks,
                    'total_fine' => $totalFine,
                ];
            }
        }
        return $result;
    }

    /**
     * Расчёт штрафа за просрочку.
     */
    private static function calculateFine($userCategory, $daysLate)
    {
        if ($userCategory == 'student') {
            return $daysLate * self::FINE_PER_DAY;
        }
        return 0;
    }

    /**
     * Выгрузка должников в CSV (открывается в Excel).
     */
    public static function debtorsCsv()
    {
        $rows = self::debtors();
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['ФИО', 'Email', 'Группа', 'Книга', 'Инв. номер', 'Срок', 'Дней просрочки', 'Штраф'], ';');
        foreach ($rows as $row) {
            foreach ($row['books'] as $b) {
                fputcsv($out, [
                    $row['user']['full_name'],
                    $row['user']['email'],
                    $row['user']['group_name'],
                    $b['title'],
                    $b['inventory_number'],
                    format_date($b['due_at']),
                    $b['days_late'],
                    $b['fine'],
                ], ';');
            }
        }
        rewind($out);
        return stream_get_contents($out);
    }

    public static function stats()
    {
        return [
            'books' => Database::fetchOne('SELECT COUNT(*) AS cnt FROM books')['cnt'],
            'copies' => Database::fetchOne('SELECT COUNT(*) AS cnt FROM copies')['cnt'],
            'readers' => Database::fetchOne("SELECT COUNT(*) AS cnt FROM users WHERE role = 'reader'")['cnt'],
            'active_loans' => Database::fetchOne('SELECT COUNT(*) AS cnt FROM loans WHERE returned_at IS NULL')['cnt'],
        ];
    }
}