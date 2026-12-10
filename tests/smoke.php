<?php
// Haqiqiy HH va SMTP ga ulanmasdan bosh sahifa, yuborish va takroriy bosishni tekshiramiz.
use App\Http\Controllers\ApplicationController;
use App\Mail\ResumeMail;
use App\Services\HeadHunter;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

// Faqat xotiradagi bazaga migratsiya qilamiz.
config(['database.connections.sqlite.database' => ':memory:', 'database.default' => 'sqlite',
    'mail.default' => 'smtp', 'mail.from.address' => 'tester@example.org',
    'resume.token' => 'test', 'resume.contact' => 'tester@example.org', 'resume.resume' => 'test-resume']);
$app->make(Kernel::class)->call('migrate', ['--force' => true]);
Http::preventStrayRequests();
Http::fake(['api.hh.ru/*' => Http::response([], 201)]);
Mail::fake();

// Ikkala kanalda yuborish uchun sun’iy yozuvlar tayyorlaymiz.
foreach (['email' => 'hr@example.org', 'hh' => '123'] as $channel => $address) {
    DB::table('targets')->insert(['channel' => $channel, 'destination' => $address,
        'company' => 'Demo', 'source' => 'https://example.org']);
}
// Web middleware odatda Blade uchun validation xatolarini ulashadi.
view()->share("errors", new Illuminate\Support\ViewErrorBag());
$controller = new ApplicationController();
if (!str_contains($controller->index()->render(), 'hr@example.org')) {
    throw new RuntimeException('Ro‘yxat brauzer uchun tayyorlanmadi.');
}

// Bir so‘rovni ikki marta bajarib, bir xil ariza takrorlanmasligini tekshiramiz.
$pdf = tempnam(storage_path('app/private'), 'test-');
try {
    $request = Request::create('/send', 'POST', ['ids' => [1, 2], 'topic' => 'BI', 'letter' => 'Salom {kompaniya}']);
    $request->setLaravelSession($app['session.store']);
    $request->session()->put('pdf', basename($pdf));
    $controller->send($request, new HeadHunter());
    $controller->send($request, new HeadHunter());
    if (Mail::sent(ResumeMail::class)->count() !== 1 || Http::recorded()->count() !== 1
        || DB::table('targets')->where('status', 'sent')->where('letter', 'Salom Demo')->count() !== 2) {
        throw new RuntimeException('Yuborish yoki takrorlanish tekshiruvi bajarilmadi.');
    }
    echo "OK\n";
} finally {
    unlink($pdf);
}
