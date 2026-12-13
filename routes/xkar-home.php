<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'xkar-home')->name('home');

Route::view('/portfolio', 'xkar-portfolio')->name('xkar.portfolio');
Route::view('/contact', 'xkar-contact')->name('xkar.contact');

Route::post('/contact', function (\Illuminate\Http\Request $request) {
    $onHomepage = $request->input('xkar-cms-contact-origin') === 'home';
    $returnTo = $onHomepage ? url('/').'#contact' : route('xkar.contact');
    $fields = $request->only(['name', 'email', 'subject', 'message']);
    $validator = \Illuminate\Support\Facades\Validator::make($fields, [
        'name' => ['required', 'string', 'max:100'],
        'email' => ['required', 'email', 'max:254'],
        'subject' => ['required', 'string', 'max:160'],
        'message' => ['required', 'string', 'max:3000'],
    ]);

    if ($validator->fails()) {
        return redirect()->to($returnTo, 303)
            ->withErrors($validator, 'xkarContact')
            ->withInput(array_filter($fields, 'is_string'));
    }
    $inquiry = $validator->validated();
    $inquiry['received_at'] = now()->toIso8601String();
    $filename = \Illuminate\Support\Str::uuid().'.json';
    $disk = \Illuminate\Support\Facades\Storage::build([
        'driver' => 'local',
        'root' => storage_path('app/private/xkar-inquiries'),
        'visibility' => 'private',
        'directory_visibility' => 'private',
        'throw' => true,
    ]);
    $disk->put($filename, json_encode($inquiry, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

    return redirect()->to($returnTo, 303)->with('xkar_contact_sent', true);
})->middleware('throttle:5,1')->name('xkar.contact.submit');
