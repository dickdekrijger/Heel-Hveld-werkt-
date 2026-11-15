<?php

namespace App\Enums;

enum Role: string
{
    case Candidate = 'candidate';
    case Employer = 'employer';
    case Admin = 'admin';
}
