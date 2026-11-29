<?php

class LoanService
{
    public static function activeLoans()
    {
        return Database::fetchAll(
            'SELECT l.*, b.title, c.inventory_number, u.full_name, u.email 
             FROM loans l
             JOIN copies c ON c.id = l.copy_id
             JOIN books b ON b.id = c.book_id
             JOIN users u ON u.id = l.user_id
             WHERE l.returned_at IS NULL
             ORDER BY l.due_at ASC'
        );
    }

    public static function userLoans($userId)
    {
        return Database::fetchAll(
            'SELECT l.*, b.title, c.inventory_number
             FROM loans l
             JOIN copies c ON c.id = l.copy_id
             JOIN books b ON b.id = c.book_id
             WHERE l.user_id = ? AND l.returned_at IS NULL
             ORDER BY l.due_at ASC',
            [$userId]
        );
    }

    public static function issueBook($copyId, $userId, $dueDate)
    {
        $copy = Database::fetchOne('SELECT * FROM copies WHERE id = ?', [$copyId]);
        if (!$copy || $copy['status'] !== 'available') {
            return ['ok' => false, 'message' => 'Экземпляр недоступен'];
        }

        $reader = Database::fetchOne('SELECT * FROM users WHERE id = ?', [$userId]);
        if (!$reader) {
            return ['ok' => false, 'message' => 'Читатель не найден'];
        }

        Database::execute(
            'INSERT INTO loans (copy_id, user_id, issued_at, due_at) VALUES (?, ?, NOW(), ?)',
            [$copyId, $userId, $dueDate]
        );
        Database::execute('UPDATE copies SET status = "issued" WHERE id = ?', [$copyId]);

        return ['ok' => true, 'message' => 'Книга выдана'];
    }

    public static function returnBook($loanId)
    {
        $loanRecord = Database::fetchOne('SELECT * FROM loans WHERE id = ?', [$loanId]);
        if (!$loanRecord) {
            return ['ok' => false, 'message' => 'Выдача не найдена'];
        }
        if ($loanRecord['returned_at'] !== null) {
            return ['ok' => false, 'message' => 'Книга уже возвращена'];
        }

        $user = Database::fetchOne('SELECT * FROM users WHERE id = ?', [$loanRecord['user_id']]);
        
        $fine = self::calculateFine($loanRecord, $user);

        Database::execute(
            'UPDATE loans SET returned_at = NOW(), fine = ? WHERE id = ?',
            [$fine, $loanId]
        );
        Database::execute('UPDATE copies SET status = "available" WHERE id = ?', [$loanRecord['copy_id']]);

        return ['ok' => true, 'message' => 'Книга возвращена', 'fine' => $fine];
    }

    private static function calculateFine($loanRecord, $user)
    {
        $fine = 0;
        $today = date('Y-m-d');
        $dueDate = date('Y-m-d', strtotime($loanRecord['due_at']));

        if ($today > $dueDate && $user['category'] === 'student') {
            $daysLate = floor((strtotime($today) - strtotime($dueDate)) / 86400);
            $fine = $daysLate * 15;
        }

        return $fine;
    }
}