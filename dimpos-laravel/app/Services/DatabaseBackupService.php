<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use PDO;

class DatabaseBackupService
{
    public const TABLES = [
        'users' => 'Pengguna',
        'settings' => 'Pengaturan',
        'categories' => 'Kategori',
        'menus' => 'Menu',
        'orders' => 'Transaksi & Draft',
        'order_items' => 'Item Transaksi',
    ];

    public function __construct(private readonly SettingService $settings) {}

    /** @return array<string, int> */
    public function tableCounts(): array
    {
        $counts = [];
        foreach (array_keys(self::TABLES) as $table) {
            $counts[$table] = DB::table($table)->count();
        }

        return $counts;
    }

    public function generateSqlDump(): string
    {
        $this->settings->set('last_backup', now()->format('Y-m-d H:i:s'));

        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $pdo = $connection->getPdo();
        $isSqlite = $driver === 'sqlite';

        $lines = [
            '-- DimPOS Laravel SQL Backup',
            '-- Toko   : ' . $this->settings->get('store_name', 'Cemil.Land'),
            '-- Dibuat : ' . now()->format('Y-m-d H:i:s'),
            '-- Driver : ' . $driver,
            '',
        ];

        if (! $isSqlite) {
            $lines[] = 'SET NAMES utf8mb4;';
            $lines[] = 'SET FOREIGN_KEY_CHECKS=0;';
            $lines[] = '';
        } else {
            $lines[] = 'PRAGMA foreign_keys=OFF;';
            $lines[] = 'BEGIN TRANSACTION;';
            $lines[] = '';
        }

        foreach (array_keys(self::TABLES) as $table) {
            $createSql = $this->createTableSql($pdo, $table, $isSqlite);
            if ($createSql === null) {
                continue;
            }

            $lines[] = "-- Tabel {$table}";
            $lines[] = "DROP TABLE IF EXISTS `{$table}`;";
            $lines[] = rtrim($createSql, ';') . ';';

            $rows = DB::table($table)->get();
            if ($rows->isNotEmpty()) {
                $cols = array_keys((array) $rows->first());
                $colList = implode(', ', array_map(fn ($c) => "`{$c}`", $cols));
                $chunks = $rows->chunk(100);

                foreach ($chunks as $chunk) {
                    $values = [];
                    foreach ($chunk as $row) {
                        $arr = (array) $row;
                        $encoded = array_map(fn ($v) => $this->quoteValue($pdo, $v), array_values($arr));
                        $values[] = '(' . implode(', ', $encoded) . ')';
                    }
                    $lines[] = "INSERT INTO `{$table}` ({$colList}) VALUES\n" . implode(",\n", $values) . ';';
                }
            }

            $lines[] = '';
        }

        if (! $isSqlite) {
            $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';
        } else {
            $lines[] = 'COMMIT;';
            $lines[] = 'PRAGMA foreign_keys=ON;';
        }

        return implode("\n", $lines) . "\n";
    }

    private function createTableSql(PDO $pdo, string $table, bool $isSqlite): ?string
    {
        if ($isSqlite) {
            $stmt = $pdo->prepare("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?");
            $stmt->execute([$table]);
            $sql = $stmt->fetchColumn();

            return is_string($sql) ? $sql : null;
        }

        $stmt = $pdo->query("SHOW CREATE TABLE `{$table}`");
        $row = $stmt ? $stmt->fetch(PDO::FETCH_NUM) : false;

        return is_array($row) && isset($row[1]) ? (string) $row[1] : null;
    }

    private function quoteValue(PDO $pdo, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return $pdo->quote((string) $value);
    }
}
