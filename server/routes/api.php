<?php

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Mail\NewContactMessageMail;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\LawDocument;
use App\Models\Page;
use App\Models\Partner;
use App\Models\TransparencyCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// The API is served from whatever host the app is deployed on — the same
// origin as the client in the current layout. Binding these routes to a
// hard-coded domain would make them unreachable everywhere else, so don't.

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get('/pages/{slug}', function ($slug) {
    return Page::where('slug', $slug)->firstOrFail();
});

// `?featured=1` narrows the list to the home-page cards and `?type=about` to one
// section of the site. Without a filter every page comes back with its full
// HTML body, which is far more than any listing needs.
Route::get('/pages', function (Request $request) {
    $query = Page::query();

    if ($request->boolean('featured')) {
        $query->where('is_featured', true);
    }

    if ($request->filled('type')) {
        $query->where('type', $request->string('type'));
    }

    return $query->get();
});

// Feeds the site menu: every page's type, slug and title, without the HTML
// bodies. The client groups these by `type` into the header/footer entries
// and applies the `show_in_*` flags per menu.
Route::get('/menu', function () {
    return Page::orderBy('id')->get([
        'id',
        'type',
        'slug',
        'title_ro',
        'title_ru',
        'show_in_header',
        'show_in_footer',
    ]);
});

Route::get('/partners', function () {
    return Partner::all();
});

// The list omits `content` — the cards only need the summary, and the full
// article is fetched per event on the detail page.
Route::get('/events', function () {
    return Event::where('is_published', true)->orderBy('date', 'desc')->get([
        'id',
        'slug',
        'title_ro',
        'title_ru',
        'description_ro',
        'description_ru',
        'date',
        'image',
    ]);
});

Route::get('/events/{slug}', function ($slug) {
    return Event::where('is_published', true)->where('slug', $slug)->firstOrFail();
});

// The only write endpoint. Messages land in the admin panel ("Mesaje"), nothing
// is e-mailed. Rate-limited per IP since the form is public and unauthenticated.
//
// Bot filtering, both silent (respond 201 so the bot thinks it worked):
//  - `website` is a honeypot: hidden from humans by CSS, bots fill every field.
//  - `started_at` is the ms timestamp the form was rendered; a human needs a
//    few seconds to type a message, a script posts instantly.
Route::post('/contact-messages', function (Request $request) {
    $data = $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255'],
        'message' => ['required', 'string', 'max:5000'],
        'website' => ['nullable', 'string'],
        'started_at' => ['required', 'integer'],
    ]);

    $elapsedMs = now()->getTimestampMs() - $data['started_at'];
    $looksLikeBot = filled($data['website'] ?? null) || $elapsedMs < 3000;

    if (! $looksLikeBot) {
        $message = ContactMessage::create(Arr::only($data, ['name', 'email', 'message']));

        // After the response, and never fatal: the message is already saved, so
        // a mail server problem must not reach the visitor.
        if ($recipients = config('mail.contact_notify')) {
            $url = ContactMessageResource::getUrl('view', ['record' => $message], panel: 'admin');
            defer(fn () => rescue(fn () => Mail::to($recipients)->send(new NewContactMessageMail($url))));
        }
    }

    return response()->json(['ok' => true], 201);
})->middleware('throttle:5,1');

Route::get('/transparency', function () {
    return TransparencyCategory::with(['documents' => function ($query) {
        $query->where('is_active', true);
    }])
        ->orderBy('sort_order', 'asc')
        ->get();
});

Route::get('/law-documents', function () {
    return LawDocument::where('is_active', true)
        ->orderBy('sort_order')
        ->orderBy('id')
        ->get();
});
