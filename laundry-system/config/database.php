<?php
/** Kết nối MySQL bằng PDO. Sửa thông tin theo XAMPP hoặc hosting. */
declare(strict_types=1);

const DB_HOST = 'localhost';
const DB_NAME = 'laundry_management';
const DB_USER = 'root';
const DB_PASS = ''; // InfinityFree cấp tên người dùng và mật khẩu riêng.
const DB_CHARSET = 'utf8mb4';

function getPDO(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}
