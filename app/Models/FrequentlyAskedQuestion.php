<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class FrequentlyAskedQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'question',
        'answer',
        'position',
        'display_front',
    ];

    /**
     * @todo Extract logic
     */
    public function getRenderedAnswerAttribute(): string
    {
        $replacements = [
            // ...
        ];

        $rendered = $this->answer;
        foreach ($replacements as $variable => $value) {
            $rendered = Str::replace(':'.$variable, $value, $rendered);
        }

        return $rendered;
    }
}
