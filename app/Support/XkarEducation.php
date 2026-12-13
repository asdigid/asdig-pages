<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class XkarEducation
{
    public const SECTIONS = ['programs' => 'Programs', 'directory' => 'Directory', 'calendar' => 'Calendar'];
    public const PROGRAM_TYPES = ['grade' => 'School grade level', 'course' => 'Training course', 'degree' => 'Degree program'];

    public static function entries(string $section): Builder
    {
        return DB::table('xkar_education_entries')->where('section', $section);
    }

    public static function batches(): Builder
    {
        return DB::table('xkar_education_batches');
    }

    public static function enrollments(int $batch): Builder
    {
        return DB::table('xkar_education_enrollments')->where('batch_id', $batch);
    }

    public static function availableBatches(): Builder
    {
        return self::batches()->join('xkar_education_entries as program', 'program.id', '=', 'xkar_education_batches.program_id')
            ->where('program.published', true)->where('program.category', 'course')
            ->where('open', true)->where('xkar_education_batches.starts_at', '>', now());
    }
}
