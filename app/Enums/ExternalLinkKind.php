<?php

namespace App\Enums;

enum ExternalLinkKind: string
{
    case Defense = 'defense';
    case ReportSigning = 'report_signing';
    case IndustryAssessment = 'industry_assessment';
}
