<?php
// HH bilan bog‘liq HTTP so‘rovlarini bitta xizmatda saqlaymiz.
namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class HeadHunter
{
    // HH ilovasi va nomzod tokeni bilan autentifikatsiya qilamiz.
    private function client()
    {
        if (!config('resume.contact') || !config('resume.token')) {
            throw new RuntimeException('HH_CONTACT_EMAIL va HH_TOKEN ni sozlang.');
        }
        return Http::baseUrl('https://api.hh.ru')->timeout(12)->withoutRedirecting()
            ->withToken(config('resume.token'))
            ->withHeaders(['HH-User-Agent' => 'ResumeDesk/1.0 ('.config('resume.contact').')']);
    }

    // Toshkent bo‘yicha qidiruvning eng yangi 50 natijasini olamiz.
    public function search(string $query): array
    {
        return $this->client()->get('/vacancies', [
            'host' => 'hh.uz', 'area' => 2759, 'text' => $query,
            'order_by' => 'publication_time', 'per_page' => 50,
        ])->throw()->json('items') ?? [];
    }

    // Nomzodning HH profilidagi rezyumesini tanlangan vakansiyaga jo‘natamiz.
    public function apply(string $id, string $resume, string $letter): void
    {
        $response = $this->client()->asMultipart()->post('/negotiations', [
            'vacancy_id' => $id, 'resume_id' => $resume, 'message' => $letter, 'host' => 'hh.uz',
        ]);
        if (!$response->successful()) {
            throw new RuntimeException('HH javobi: HTTP '.$response->status());
        }
    }
}
