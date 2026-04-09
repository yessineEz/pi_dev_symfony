<?php
$host = '127.0.0.1';
$db   = 'pi_dev_3a11_2';
$user = 'root';
$pass = ''; // default empty for XAMPP
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    $sql = "
    CREATE TABLE IF NOT EXISTS reset_password_request (
        id INT AUTO_INCREMENT NOT NULL,
        user_id INT NOT NULL,
        selector VARCHAR(20) NOT NULL,
        hashed_token VARCHAR(100) NOT NULL,
        requested_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
        expires_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
        INDEX IDX_7CE748AA76ED395 (user_id),
        PRIMARY KEY(id),
        CONSTRAINT FK_7CE748AA76ED395 FOREIGN KEY (user_id) REFERENCES utilisateur (id)
    ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB;
    ";
    
    $pdo->exec($sql);
    echo "Table reset_password_request created successfully!\n";
} catch (\PDOException $e) {
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}
