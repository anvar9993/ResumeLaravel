<?php
// SMTP ulanishini xat yubormasdan tekshiramiz.
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Tekshiruv SMTP sozlamalari bilan bajarilishini ta’minlaymiz.
if (config('mail.default') !== 'smtp') {
    fwrite(STDERR, "MAIL_MAILER=smtp bo‘lishi kerak.\n");
    exit(1);
}

try {
    // Xat shabloni va yuboruvchi manzilini ham tekshiramiz.
    new Symfony\Component\Mime\Address((string) config('mail.from.address'));
    view('letter', ['letter' => 'SMTP tekshiruvi'])->render();
    $transport = Illuminate\Support\Facades\Mail::mailer('smtp')->getSymfonyTransport();
    $transport->start();
    $transport->stop();
    echo "OK: SMTP ulanishi va autentifikatsiya bajarildi. Xat yuborilmadi.\n";
} catch (Throwable $error) {
    // Maxfiy sozlamalarni diagnostika matnidan olib tashlaymiz.
    $message = $error->getMessage();
    $secrets = array_filter([
        config('mail.mailers.smtp.password'),
        config('mail.mailers.smtp.username'),
        config('mail.mailers.smtp.url'),
    ], fn ($value) => is_string($value) && $value !== '');
    foreach ($secrets as $secret) {
        $message = str_replace([$secret, base64_encode($secret)], '[yashirilgan]', $message);
    }
    echo "Xato: ".$message."\n";
    exit(1);
}
