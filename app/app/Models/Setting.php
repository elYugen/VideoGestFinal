<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Réglage modifiable depuis l'interface ; les valeurs par défaut sont dans config/creatoros.php. */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['value' => 'json'];
    }
}
