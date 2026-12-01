<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


#[Fillable(['date'])]
class SpecialDay extends Model
{
    /** @use HasFactory<\Database\Factories\SpecialDayFactory> */
    use HasFactory;
}
