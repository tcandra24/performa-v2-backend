<?php

namespace App\Enums\KeyPerformanceIndicator;

enum ScoreBasis: string
{
    /** Skor dicocokkan dengan persentase pencapaian terhadap target. */
    case Achievement = 'achievement';

    /** Skor dicocokkan langsung dengan nilai aktual. */
    case Value = 'value';
}
