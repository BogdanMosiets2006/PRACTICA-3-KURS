<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EnergyProduction extends Model
{
    use HasFactory;

    protected $fillable = [
        'region',
        'country',
        'year_2000',
        'year_2005',
        'year_2010',
    ];

    protected $casts = [
        'year_2000' => 'float',
        'year_2005' => 'float',
        'year_2010' => 'float',
    ];

    /** Абсолютный прирост 2000 -> 2005 */
    public function getGrowth20002005Attribute(): float
    {
        return round($this->year_2005 - $this->year_2000, 2);
    }

    /** Прирост 2000 -> 2010 в процентах */
    public function getGrowthPercent20002010Attribute(): ?float
    {
        if ((float) $this->year_2000 === 0.0) {
            return null;
        }

        return round((($this->year_2010 - $this->year_2000) / $this->year_2000) * 100, 2);
    }
}
