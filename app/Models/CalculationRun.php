<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalculationRun extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['nama', 'metode_ringkas', 'bobot_json', 'creator_name'];

    protected function casts(): array
    {
        return ['bobot_json' => 'array', 'workbook_result' => 'array'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
