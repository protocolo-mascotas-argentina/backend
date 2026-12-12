<?php

namespace App\Enums;

enum CaseReviewRunStatus: string
{
    case Building = 'building';
    case Ready = 'ready';
    case Failed = 'failed';
}
