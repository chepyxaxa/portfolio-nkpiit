
<?php

class Database
{
    private string $dbPath;

    public function __construct()
    {
        $this->dbPath = __DIR__ . '/../../database/portfolio.db';
    }

    public function connect(): PDO
    {
        try {
            $pdo = new Pdo\Sqlite('sqlite:' . $this->dbPath);

            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

            $pdo->exec('PRAGMA foreign_keys = ON');

            // Поиск без учёта регистра, включая русские буквы
            $pdo->createFunction(
                'UNICODE_LOWER',
                function ($value) {
                    return mb_strtolower((string) $value, 'UTF-8');
                },
                1
            );

            return $pdo;

        } catch (PDOException $e) {
            die('Ошибка подключения к базе данных: ' . $e->getMessage());
        }
    }
}
