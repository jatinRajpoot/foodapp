<?php
namespace Backend;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    private static ?PDO $connection = null;
    private static array $config = [];

    public static function configure(array $config): void
    {
        self::$config = $config;
    }

    public static function connection(): PDO
    {
        if (!self::$connection) {
            self::bootstrap();
        }

        return self::$connection;
    }

    private static function bootstrap(): void
    {
        if (!extension_loaded('pdo_mysql')) {
            throw new RuntimeException('The pdo_mysql extension is required.');
        }

        $host = self::$config['db_host'] ?? '127.0.0.1';
        $port = (string) (self::$config['db_port'] ?? 3306);
        $user = self::$config['db_user'] ?? 'root';
        $password = self::$config['db_password'] ?? '';
        $dbName = self::$config['db_name'] ?? 'tastepoint';

        try {
            $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";
            $pdo = new PDO($dsn, $user, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $exception) {
            throw new RuntimeException('Unable to connect to MySQL: ' . $exception->getMessage(), 0, $exception);
        }

        $pdo->exec(sprintf('CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci', $dbName));
        $pdo->exec(sprintf('USE `%s`', $dbName));

        self::$connection = $pdo;

        self::createSchema();
        self::seedDefaults();
    }

    private static function createSchema(): void
    {
        $queries = [
            'CREATE TABLE IF NOT EXISTS menu_items (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(120) NOT NULL,
                description TEXT NOT NULL,
                price DECIMAL(10,2) NOT NULL,
                category VARCHAR(50) NOT NULL,
                image_url VARCHAR(255) NOT NULL,
                is_featured TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
            'CREATE TABLE IF NOT EXISTS orders (
                id INT AUTO_INCREMENT PRIMARY KEY,
                customer_name VARCHAR(120) NOT NULL,
                customer_email VARCHAR(150) NOT NULL,
                customer_phone VARCHAR(25) NOT NULL,
                customer_address VARCHAR(255) NOT NULL,
                total_amount DECIMAL(10,2) NOT NULL,
                status ENUM("pending","preparing","completed","cancelled") DEFAULT "pending",
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
            'CREATE TABLE IF NOT EXISTS order_items (
                id INT AUTO_INCREMENT PRIMARY KEY,
                order_id INT NOT NULL,
                menu_item_id INT NULL,
                item_name VARCHAR(120) NOT NULL,
                price DECIMAL(10,2) NOT NULL,
                quantity INT NOT NULL,
                FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
                FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
            'CREATE TABLE IF NOT EXISTS contact_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(120) NOT NULL,
                email VARCHAR(150) NOT NULL,
                message TEXT NOT NULL,
                status ENUM("new","reviewed","closed") DEFAULT "new",
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
            'CREATE TABLE IF NOT EXISTS admins (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(60) UNIQUE NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        ];

        foreach ($queries as $query) {
            self::$connection->exec($query);
        }

    }

    private static function seedDefaults(): void
    {
        self::seedMenuItems();
        self::seedAdminUser();
    }

    private static function seedMenuItems(): void
    {
        $count = (int) self::$connection->query('SELECT COUNT(*) FROM menu_items')->fetchColumn();
        if ($count > 0) {
            return;
        }

        $items = [
            ['Margherita Pizza', 'Classic pizza with tomato sauce, mozzarella, and basil', 12.99, 'pizza', 'img/food/p1.jpg', 1],
            ['Pepperoni Pizza', 'Pizza topped with pepperoni and mozzarella cheese', 14.99, 'pizza', 'img/category/pizza.jpg', 1],
            ['Cheeseburger', 'Juicy beef burger with cheese, lettuce, and tomato', 9.99, 'burger', 'img/food/b1.jpg', 1],
            ['Chicken Burger', 'Grilled chicken breast with special sauce', 10.99, 'burger', 'img/category/burger.jpg', 0],
            ['Club Sandwich', 'Triple-decker sandwich with turkey, bacon, and vegetables', 8.99, 'sandwich', 'img/food/s1.jpg', 0],
            ['Veggie Sandwich', 'Fresh vegetables with hummus and sprouts', 7.99, 'sandwich', 'img/category/sandwich.jpg', 0],
        ];

        $stmt = self::$connection->prepare('INSERT INTO menu_items (name, description, price, category, image_url, is_featured) VALUES (?, ?, ?, ?, ?, ?)');
        foreach ($items as $item) {
            $stmt->execute($item);
        }
    }

    private static function seedAdminUser(): void
    {
        $count = (int) self::$connection->query('SELECT COUNT(*) FROM admins')->fetchColumn();
        if ($count > 0) {
            return;
        }

        $default = self::$config['default_admin'] ?? ['username' => 'admin', 'password' => 'admin123'];
        $username = $default['username'];
        $password = password_hash($default['password'], PASSWORD_DEFAULT);

        $stmt = self::$connection->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
        $stmt->execute([$username, $password]);
    }
}
