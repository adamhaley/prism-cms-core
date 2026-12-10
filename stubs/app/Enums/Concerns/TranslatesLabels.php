<?php

declare(strict_types=1);

namespace App\Enums\Concerns;

/**
 * Enum labels from `lang/en/enums.php`, keyed by the enum's class and the case's value.
 */
trait TranslatesLabels
{
    public function getLabel(): string
    {
        return trans('enums.'.static::class.'.'.$this->value);
    }
}
