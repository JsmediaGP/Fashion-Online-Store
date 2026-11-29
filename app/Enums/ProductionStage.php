<?php

namespace App\Enums;

enum ProductionStage: string
{
    case FabricConfirmed = 'fabric_confirmed';
    case Cutting = 'cutting';
    case Sewing = 'sewing';
    case FittingRequired = 'fitting_required';
    case Adjustments = 'adjustments';
    case QualityCheck = 'quality_check';
    case Ready = 'ready';

    public function label(): string
    {
        return str($this->value)->replace('_', ' ')->title()->toString();
    }
}
