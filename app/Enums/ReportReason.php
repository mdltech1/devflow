<?php

namespace App\Enums;

enum ReportReason: string
{
    case Spam = 'spam';
    case Inappropriate = 'inappropriate';
    case Offensive = 'offensive';
    case Duplicate = 'duplicate';
    case Misleading = 'misleading';
    case Other = 'other';
}
