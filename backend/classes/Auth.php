<?php

class Auth
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Регистрация нового пользователя
    public function register(
        string $firstName,
        string $lastName,
        string $email,
        string $password
    ): bool {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $sql = "
            INSERT INTO users (
                first_name,
                last_name,
                email,
                password_hash
            )
            VALUES (
                :first_name,
                :last_name,
                :email,
                :password_hash
            )
        ";

        $statement = $this->db->prepare($sql);

        return $statement->execute([
            ':first_name' => $firstName,
            ':last_name' => $lastName,
            ':email' => $email,
            ':password_hash' => $passwordHash
        ]);
    }

    // Поиск пользователя по электронной почте
    public function findUserByEmail(string $email): array|false
    {
        $statement = $this->db->prepare("
            SELECT *
            FROM users
            WHERE email = :email
            LIMIT 1
        ");

        $statement->execute([
            ':email' => $email
        ]);

        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // Авторизация пользователя
    public function login(string $email, string $password): array|false
    {
        $user = $this->findUserByEmail($email);

        if (!$user) {
            return false;
        }

        if (!password_verify($password, $user['password_hash'])) {
            return false;
        }

        if ((int) $user['is_blocked'] === 1) {
            return false;
        }

        return $user;
    }
}