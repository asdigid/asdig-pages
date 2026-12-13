<?php

use App\Support\XkarAccess;
use App\Support\XkarAdmissions;
use App\Support\XkarModules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

Route::post('education/admissions/{page}', function (Request $request, int $page) {
    abort_unless(isset(XkarModules::enabled()['education']) && XkarAdmissions::pageId() === $page, 404);
    $entry = XkarAdmissions::pages()->where('id', $page)->first(['id', 'slug']);
    abort_unless($entry, 404);
    $data = $request->validate([
        'name' => 'required|string|max:120',
        'email' => 'required|email|max:254',
        'message' => 'required|string|max:2000',
        'website' => 'prohibited',
    ]);
    DB::table('xkar_admission_inquiries')->insert([
        'name' => $data['name'],
        'email' => $data['email'],
        'message' => $data['message'],
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return redirect(url('pages/'.$entry->slug).'#admissions-inquiry', 303)
        ->with('admission_received', true);
})->whereNumber('page')->middleware(['signed', 'throttle:5,1'])->name('xkar.education.submit');

$authorizeEducation = static function (Request $request): void {
    abort_unless(XkarAccess::canSee($request->user()->id, 'settings'), 403);
    abort_unless(isset(XkarModules::enabled()['education']), 404);
};

Route::middleware(['auth', 'cache.headers:private;no_store'])->prefix('admin/modules/education')
    ->group(function () use ($authorizeEducation) {
        Route::get('admissions', function (Request $request) use ($authorizeEducation) {
            $authorizeEducation($request);
            $status = $request->validate(['status' => ['nullable', Rule::in(array_keys(XkarAdmissions::STATUSES))]])['status'] ?? null;
            $inquiries = DB::table('xkar_admission_inquiries')
                ->when($status, fn ($query) => $query->where('status', $status))
                ->orderByDesc('id')->paginate(20)->withQueryString();

            return view('xkar-cms.education.inbox', compact('inquiries', 'status'));
        })->name('xkar.education.inbox');

        Route::get('admissions/settings', function (Request $request) use ($authorizeEducation) {
            $authorizeEducation($request);
            $pages = XkarAdmissions::pages()->orderBy('title')->orderBy('id')->get(['id', 'title', 'slug']);
            $pageId = XkarAdmissions::pageId();

            return view('xkar-cms.education.settings', compact('pages', 'pageId'));
        })->name('xkar.education.settings');

        Route::post('admissions/settings', function (Request $request) use ($authorizeEducation) {
            $authorizeEducation($request);
            $data = $request->validate([
                'page_id' => ['required', 'integer', 'min:0', function ($attribute, $value, $fail) {
                    if ((int) $value !== 0 && !XkarAdmissions::pages()->where('id', $value)->exists()) {
                        $fail('Choose a published top-level page.');
                    }
                }],
            ]);
            DB::table('xkar_cms_settings')->upsert([
                ['key' => XkarAdmissions::PAGE_SETTING, 'value' => (string) $data['page_id']],
            ], ['key'], ['value']);

            return redirect()->route('xkar.education.settings', [], 303)->with('saved', 'Admissions settings saved.');
        })->name('xkar.education.settings.update');

        Route::patch('admissions/{inquiry}', function (Request $request, int $inquiry) use ($authorizeEducation) {
            $authorizeEducation($request);
            $data = $request->validate(['status' => ['required', Rule::in(array_keys(XkarAdmissions::STATUSES))]]);
            $query = DB::table('xkar_admission_inquiries')->where('id', $inquiry);
            abort_unless($query->exists(), 404);
            $query->update(['status' => $data['status'], 'updated_at' => now()]);

            return back(303)->with('saved', 'Inquiry status saved.');
        })->whereNumber('inquiry')->name('xkar.education.inquiry.update');
    });

require __DIR__.'/xkar-education-catalog.php';
