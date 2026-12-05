<?php

namespace App\Support;

class Format
{
    public static function rupiah(int|float $amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }

    public static function initials(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [''];
        $first = mb_substr($words[0] ?? '', 0, 1);
        $second = isset($words[1]) ? mb_substr($words[1], 0, 1) : '';

        return mb_strtoupper($first . $second) ?: '?';
    }

    public static function typeLabels(): array
    {
        return [
            'takeaway' => 'Takeaway',
            'delivery' => 'Delivery',
        ];
    }

    public static function typeLabel(string $type): string
    {
        return self::typeLabels()[$type] ?? ucfirst($type);
    }

    public static function paymentLabels(): array
    {
        return [
            'cash' => 'Cash',
            'qris' => 'QRIS',
            'transfer' => 'Transfer Bank',
        ];
    }

    public static function paymentLabel(string $method): string
    {
        return self::paymentLabels()[$method] ?? ucfirst($method);
    }

    public static function statusLabels(): array
    {
        return [
            'baru' => 'Baru',
            'diproses' => 'Diproses',
            'siap' => 'Siap Ambil/Antar',
            'selesai' => 'Selesai',
            'batal' => 'Batal',
        ];
    }

    public static function statusLabel(string $status): string
    {
        if ($status === 'draft') {
            return 'Draft';
        }

        return self::statusLabels()[$status] ?? ucfirst($status);
    }
}
