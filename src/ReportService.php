<?php

class ReportService
{
    /**
     * Список должников: читатели с просроченными книгами и суммой штрафа.
     */
    public static function debtors()
    {
        $result = [];

        $rows = Database::fetchAll("
            SELECT
                u.id,
                u.full_name,
                u.email,
                u.group_name,
                u.category,
                l.due_at,
                c.inventory_number,
                b.title
            FROM users u
            INNER JOIN loans l ON l.user_id = u.id
            INNER JOIN copies c ON c.id = l.copy_id
            INNER JOIN books b ON b.id = c.book_id
            WHERE u.role = 'reader'
                AND l.returned_at IS NULL
                AND l.due_at < CURDATE()
            ORDER BY u.full_name
        ");

        foreach ($rows as $row) {

            $daysLate = floor(
                (strtotime(date('Y-m-d')) - strtotime($row['due_at'])) / 86400
            );

            $fine = self::calculateFine(
                $row['category'],
                $daysLate
            );

            if (!isset($result[$row['id']])) {
                $result[$row['id']] = [
                    'user' => [
                        'id' => $row['id'],
                        'full_name' => $row['full_name'],
                        'email' => $row['email'],
                        'group_name' => $row['group_name'],
                        'category' => $row['category']
                    ],
                    'books' => [],
                    'total_fine' => 0
                ];
            }

            $result[$row['id']]['books'][] = [
                'title' => $row['title'],
                'inventory_number' => $row['inventory_number'],
                'due_at' => $row['due_at'],
                'days_late' => $daysLate,
                'fine' => $fine
            ];

            $result[$row['id']]['total_fine'] += $fine;
        }

        return array_values($result);
    }

    /**
     * Расчёт штрафа за просрочку.
     */
    private static function calculateFine($userCategory, $daysLate)
    {
        if ($userCategory === 'student') {
            return $daysLate * 15;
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

        fputcsv(
            $out,
            [
                'ФИО',
                'Email',
                'Группа',
                'Книга',
                'Инв. номер',
                'Срок',
                'Дней просрочки',
                'Штраф'
            ],
            ';'
        );

        foreach ($rows as $row) {
            foreach ($row['books'] as $b) {
                fputcsv(
                    $out,
                    [
                        $row['user']['full_name'],
                        $row['user']['email'],
                        $row['user']['group_name'],
                        $b['title'],
                        $b['inventory_number'],
                        format_date($b['due_at']),
                        $b['days_late'],
                        $b['fine']
                    ],
                    ';'
                );
            }
        }

        rewind($out);
        return stream_get_contents($out);
    }

    /**
     * Статистика библиотеки.
     */
    public static function stats()
    {
        return [
            'books' => Database::fetchOne(
                'SELECT COUNT(*) AS cnt FROM books'
            )['cnt'],

            'copies' => Database::fetchOne(
                'SELECT COUNT(*) AS cnt FROM copies'
            )['cnt'],

            'readers' => Database::fetchOne(
                "SELECT COUNT(*) AS cnt FROM users WHERE role = 'reader'"
            )['cnt'],

            'active_loans' => Database::fetchOne(
                'SELECT COUNT(*) AS cnt FROM loans WHERE returned_at IS NULL'
            )['cnt']
        ];
    }
}