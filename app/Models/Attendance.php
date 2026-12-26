<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    public const STATUS_HADIR = 'hadir';
    public const STATUS_TELAT = 'telat';
    public const STATUS_IZIN  = 'izin';
    public const STATUS_SAKIT = 'sakit';
    public const STATUS_ALPA  = 'alpa';
    public const STATUS_LIBUR = 'libur';

    protected $fillable = [
        'employee_id',
        'date',
        'status',
        'check_in_at',
        'check_in_lat',
        'check_in_lng',
        'check_in_accuracy',
        'check_in_photo',
        'check_in_source',
        'check_out_at',
        'check_out_lat',
        'check_out_lng',
        'check_out_accuracy',
        'check_out_photo',
        'check_out_source',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'date' => 'date',
        'check_in_at' => 'datetime',
        'check_out_at' => 'datetime',
        'check_in_lat' => 'float',
        'check_in_lng' => 'float',
        'check_in_accuracy' => 'float',
        'check_out_lat' => 'float',
        'check_out_lng' => 'float',
        'check_out_accuracy' => 'float',
    ];

    public static function statusLabels(): array
    {
        return [
            self::STATUS_HADIR => 'Hadir',
            self::STATUS_TELAT => 'Telat',
            self::STATUS_IZIN  => 'Izin',
            self::STATUS_SAKIT => 'Sakit',
            self::STATUS_ALPA  => 'Alpa',
            self::STATUS_LIBUR => 'Libur',
        ];
    }

    public static function statusCode(string $status): string
    {
        return match ($status) {
            self::STATUS_HADIR => 'H',
            self::STATUS_TELAT => 'T',
            self::STATUS_IZIN  => 'I',
            self::STATUS_SAKIT => 'S',
            self::STATUS_ALPA  => 'A',
            self::STATUS_LIBUR => 'L',
            default => '-',
        };
    }

    public static function statusColor(string $status): string
    {
        return match ($status) {
            self::STATUS_HADIR => 'emerald',
            self::STATUS_TELAT => 'amber',
            self::STATUS_IZIN  => 'sky',
            self::STATUS_SAKIT => 'purple',
            self::STATUS_ALPA  => 'rose',
            self::STATUS_LIBUR => 'zinc',
            default => 'zinc',
        };
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function checkInMapsUrl(): ?string
    {
        if ($this->check_in_lat === null || $this->check_in_lng === null) {
            return null;
        }
        return "https://www.google.com/maps?q={$this->check_in_lat},{$this->check_in_lng}";
    }

    public function checkOutMapsUrl(): ?string
    {
        if ($this->check_out_lat === null || $this->check_out_lng === null) {
            return null;
        }
        return "https://www.google.com/maps?q={$this->check_out_lat},{$this->check_out_lng}";
    }
}
