<?php

namespace App\Enums;

/**
 * What the person who saw an animal says about one of its lost look-alikes.
 */
enum SighterAnswer: string
{
    case ThisIsIt = 'yes';
    case NotIt = 'no';
}
