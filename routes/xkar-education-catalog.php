<?php

use App\Support\XkarEducation;
use App\Support\XkarModules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

$dates = [
    'starts_at' => 'required|date_format:Y-m-d\TH:i',
    'ends_at' => 'required|date_format:Y-m-d\TH:i|after:starts_at',
];
$enabled = static function (): void {
    abort_unless(isset(XkarModules::enabled()['education']), 404);
};

Route::get('education/{section}', function (Request $request, string $section) use ($enabled) {
    $enabled();
    $filters = $request->validate([
        'q' => 'nullable|string|max:120',
        'type' => ['nullable', Rule::in(array_keys(XkarEducation::PROGRAM_TYPES))],
    ]);
    $query = XkarEducation::entries($section)->where('published', true);
    if ($section === 'programs') {
        $query->when($filters['type'] ?? null, fn ($query, $type) => $query->where('category', $type));
    }
    $query->when($filters['q'] ?? null, fn ($query, $term) => $query->where(fn ($query) =>
        $query->whereLike('title', '%'.$term.'%')->orWhereLike('group_name', '%'.$term.'%')));
    $entries = $query->orderBy($section === 'calendar' ? 'starts_at' : 'title')->orderBy('id')->paginate(20)->withQueryString();

    return view('xkar-cms.education.public-catalog', compact('section', 'entries'));
})->whereIn('section', array_keys(XkarEducation::SECTIONS))->name('xkar.education.public.catalog');

Route::get('education/enrollment', function () use ($enabled) {
    $enabled();
    $batches = XkarEducation::availableBatches()->orderBy('xkar_education_batches.starts_at')
        ->paginate(20, ['xkar_education_batches.*', 'program.title as program_title']);

    return view('xkar-cms.education.public-enrollment', compact('batches'));
})->name('xkar.education.public.enrollment');

Route::post('education/enrollment/{batch}', function (Request $request, int $batch) use ($enabled) {
    $enabled();
    $data = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:254']);
    DB::transaction(function () use ($batch, $data) {
        $record = XkarEducation::batches()->where('id', $batch)->lockForUpdate()->first();
        abort_unless($record && XkarEducation::availableBatches()->where('xkar_education_batches.id', $batch)->exists(), 404);
        $email = mb_strtolower($data['email']);
        $existing = XkarEducation::enrollments($batch)->where('email', $email)->first();
        if ($existing && !$existing->cancelled_at) {
            return;
        }
        if (XkarEducation::enrollments($batch)->whereNull('cancelled_at')->count() >= $record->capacity) {
            throw ValidationException::withMessages(['batch' => 'This batch is full. Please choose another batch.']);
        }
        DB::table('xkar_education_enrollments')->upsert([
            'batch_id' => $batch, 'email' => $email, 'name' => $data['name'],
            'cancelled_at' => null, 'created_at' => now(), 'updated_at' => now(),
        ], ['batch_id', 'email'], ['name', 'cancelled_at', 'updated_at']);
    }, 3);

    return redirect()->route('xkar.education.public.enrollment', [], 303)->with('saved', 'Your enrollment is recorded.');
})->whereNumber('batch')->middleware('throttle:5,1')->name('xkar.education.enroll');

Route::middleware(['auth', 'cache.headers:private;no_store'])->prefix('admin/modules/education')
    ->group(function () use ($authorizeEducation, $dates) {
        Route::get('{section}', function (Request $request, string $section) use ($authorizeEducation) {
            $authorizeEducation($request);
            $entries = XkarEducation::entries($section)->latest('id')->paginate(20);
            $edit = $request->validate(['edit' => 'nullable|integer|min:1'])['edit'] ?? null;
            $entry = $edit ? XkarEducation::entries($section)->find($edit) : null;
            abort_if($edit && !$entry, 404);

            return view('xkar-cms.education.catalog', compact('section', 'entries', 'entry'));
        })->whereIn('section', array_keys(XkarEducation::SECTIONS))->name('xkar.education.catalog');

        Route::post('{section}/{entry?}', function (Request $request, string $section, ?int $entry = null) use ($authorizeEducation, $dates) {
            $authorizeEducation($request);
            $fields = match ($section) {
                'programs' => ['category' => ['required', Rule::in(array_keys(XkarEducation::PROGRAM_TYPES))], 'group_name' => 'nullable|string|max:120'],
                'directory' => ['group_name' => 'required|string|max:120'],
                'calendar' => $dates + ['location' => 'nullable|string|max:160'],
            };
            $data = $request->validate($fields + [
                'title' => 'required|string|max:160', 'description' => 'required|string|max:10000', 'published' => 'required|boolean',
            ]);
            foreach (array_intersect_key($data, $dates) as $key => $date) {
                $data[$key] = str_replace('T', ' ', $date).':00';
            }
            if ($entry !== null) {
                $query = XkarEducation::entries($section)->where('id', $entry);
                DB::transaction(function () use ($query, $section, $data, $entry) {
                    $current = (clone $query)->lockForUpdate()->first();
                    abort_unless($current, 404);
                    if ($section === 'programs' && $current->category !== $data['category']
                        && XkarEducation::batches()->where('program_id', $entry)->exists()) {
                        throw ValidationException::withMessages(['category' => 'A program with course batches must remain a training course.']);
                    }
                    $query->update($data + ['updated_at' => now()]);
                }, 3);
            } else {
                XkarEducation::entries($section)->insert($data + ['section' => $section, 'created_at' => now(), 'updated_at' => now()]);
            }

            return redirect()->route('xkar.education.catalog', $section, 303)->with('saved', 'Entry saved.');
        })->whereIn('section', array_keys(XkarEducation::SECTIONS))->whereNumber('entry')->name('xkar.education.catalog.save');

        Route::get('enrollment/{batch?}', function (Request $request, ?int $batch = null) use ($authorizeEducation) {
            $authorizeEducation($request);
            $courses = XkarEducation::entries('programs')->where('category', 'course')->orderBy('title')->get(['id', 'title']);
            $batches = XkarEducation::batches()->latest('id')->paginate(20);
            $selected = $batch === null ? null : XkarEducation::batches()->find($batch);
            abort_if($batch !== null && !$selected, 404);
            $enrollments = $selected ? XkarEducation::enrollments($batch)->latest('id')->paginate(20, ['*'], 'registrations') : null;

            return view('xkar-cms.education.enrollment', compact('courses', 'batches', 'selected', 'enrollments'));
        })->whereNumber('batch')->name('xkar.education.enrollment');

        Route::post('enrollment/{batch?}', function (Request $request, ?int $batch = null) use ($authorizeEducation, $dates) {
            $authorizeEducation($request);
            $data = $request->validate($dates + [
                'title' => 'required|string|max:160', 'program_id' => 'required|integer',
                'capacity' => 'required|integer|min:1|max:10000', 'open' => 'required|boolean',
            ]);
            foreach (array_keys($dates) as $key) {
                $data[$key] = str_replace('T', ' ', $data[$key]).':00';
            }
            $id = DB::transaction(function () use ($data, $batch) {
                $course = XkarEducation::entries('programs')->where('id', $data['program_id'])->lockForUpdate()->first();
                if (!$course || $course->category !== 'course') {
                    throw ValidationException::withMessages(['program_id' => 'Choose a training course.']);
                }
                if ($batch === null) {
                    return XkarEducation::batches()->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
                }
                $query = XkarEducation::batches()->where('id', $batch);
                $current = (clone $query)->lockForUpdate()->first();
                abort_unless($current, 404);
                $registrations = XkarEducation::enrollments($batch);
                if ((int) $current->program_id !== (int) $data['program_id'] && (clone $registrations)->exists()) {
                    throw ValidationException::withMessages(['program_id' => 'A batch with registrations cannot change courses.']);
                }
                if ($data['capacity'] < $registrations->whereNull('cancelled_at')->count()) {
                    throw ValidationException::withMessages(['capacity' => 'Capacity cannot be below the number already enrolled.']);
                }
                $query->update($data + ['updated_at' => now()]);

                return $batch;
            }, 3);

            return redirect()->route('xkar.education.enrollment', $id, 303)->with('saved', 'Course batch saved.');
        })->whereNumber('batch')->name('xkar.education.batch.save');

        Route::post('enrollment/{batch}/registrations/{registration}/cancel', function (Request $request, int $batch, int $registration) use ($authorizeEducation) {
            $authorizeEducation($request);
            DB::transaction(function () use ($batch, $registration) {
                abort_unless(XkarEducation::batches()->where('id', $batch)->lockForUpdate()->first(), 404);
                $query = XkarEducation::enrollments($batch)->where('id', $registration);
                abort_unless((clone $query)->exists(), 404);
                $query->whereNull('cancelled_at')->update(['cancelled_at' => now(), 'updated_at' => now()]);
            }, 3);

            return redirect()->route('xkar.education.enrollment', $batch, 303)->with('saved', 'Enrollment cancelled.');
        })->whereNumber(['batch', 'registration'])->name('xkar.education.enrollment.cancel');
    });
