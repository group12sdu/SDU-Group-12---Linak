<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CleaningSetting extends Model
{
    public const MODES = ['cleaning_up', 'cleaning_down', 'presentation'];

    protected $fillable = ['enabled', 'time', 'mode', 'active', 'last_run_date'];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'active' => 'boolean',
            'last_run_date' => 'date',
        ];
    }

    /** There is only ever one row. */
    public static function current(): self
    {
        return static::firstOrCreate(['id' => 1], [
            'enabled' => false,
            'time' => '18:00',
            'mode' => 'cleaning_up',
            'active' => false,
        ]);
    }

    public function targetHeight(): int
    {
        return match ($this->mode) {
            'cleaning_down' => User::MIN_HEIGHT,
            'presentation' => 95,
            default => User::MAX_HEIGHT,
        };
    }
}
