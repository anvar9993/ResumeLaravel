<?php
// Ro‘yxat, import, rezyume va yuborish amallarini boshqaramiz.
namespace App\Http\Controllers;

use App\Mail\ResumeMail;
use App\Services\CompanyContacts;
use App\Services\HeadHunter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ApplicationController
{
    // Tayyor arizalar va yuborish tarixini bitta sahifaga chiqaramiz.
    public function index()
    {
        return view('home', ['targets' => DB::table('targets')->orderByDesc('id')->paginate(50)]);
    }

    // HH qidiruv natijalarini takrorlamasdan saqlaymiz.
    public function vacancies(Request $request, HeadHunter $hh)
    {
        $data = $request->validate(['query' => 'required|string|max:150']);
        try {
            $items = $hh->search($data['query']);
        } catch (Throwable) {
            return back()->withErrors('HH qidiruvi bajarilmadi. Token, aloqa emaili va ulanishni tekshiring.');
        }
        $added = 0;
        foreach ($items as $item) {
            $added += DB::table('targets')->insertOrIgnore([
                'channel' => 'hh', 'destination' => $item['id'], 'role' => $item['name'],
                'company' => $item['employer']['name'], 'source' => $item['alternate_url'],
            ]);
        }
        return back()->with('notice', "$added ta yangi vakansiya qo‘shildi.");
    }

    // Kiritilgan saytlar bo‘yicha email va uni topgan sahifamizni saqlaymiz.
    public function contacts(Request $request, CompanyContacts $finder)
    {
        $data = $request->validate(['sites' => 'required|string|max:4000']);
        $sites = array_unique(preg_split('/\s+/', trim($data['sites'])));
        if (count($sites) > 5) { return back()->withErrors('Bir importda 5 tagacha sayt kiriting.'); }
        $notes = [];
        foreach ($sites as $site) {
            try {
                $found = $finder->find($site);
                $added = 0;
                foreach ($found as $email => $source) {
                    $added += DB::table('targets')->insertOrIgnore([
                        'channel' => 'email', 'destination' => $email,
                        'company' => parse_url($site, PHP_URL_HOST), 'source' => $source,
                    ]);
                }
                $notes[] = "$site — $added ta yangi email.";
            } catch (Throwable) {
                $notes[] = "$site — o‘qilmadi. Yakuniy HTTPS manzilini tekshiring.";
            }
        }
        return back()->with('notice', implode(' ', $notes));
    }

    // PDF faylni mazmuniga mos nom bilan yopiq papkaga saqlaymiz.
    public function upload(Request $request)
    {
        $request->validate(['resume' => 'required|file|mimes:pdf|max:5120']);
        $file = $request->file('resume');
        $name = hash_file('sha256', $file->getRealPath()).'.pdf';
        $file->move(storage_path('app/private'), $name);
        $request->session()->put('pdf', $name);
        return back()->with('notice', 'PDF tanlandi.');
    }

    // Tanlangan arizalarni band qilib, har birining natijasini alohida yozamiz.
    public function send(Request $request, HeadHunter $hh)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:50', 'ids.*' => 'integer|distinct|exists:targets,id',
            'topic' => 'required|string|max:150|not_regex:/[\r\n]/',
            'letter' => 'required|string|max:5000',
        ]);
        $rows = DB::table('targets')->whereIn('id', $data['ids'])->where('status', 'draft')->get();
        $file = $request->session()->get('pdf');
        $pdf = storage_path('app/private/'.basename($file ?? ''));
        if ($rows->contains('channel', 'email') && (!is_file($pdf) || config('mail.default') !== 'smtp' || !config('mail.from.address'))) {
            return back()->withErrors('Email uchun PDF yuklang, SMTP va MAIL_FROM_ADDRESS ni sozlang.')->withInput();
        }
        if ($rows->contains('channel', 'hh') && (!config('resume.resume') || !config('resume.token') || !config('resume.contact'))) {
            return back()->withErrors('HH uchun token, aloqa emaili va rezyume ID sini kiriting.')->withInput();
        }
        $sent = 0;
        $check = 0;
        foreach ($rows as $row) {
            $entry = DB::table('targets')->where('id', $row->id);
            $letter = strtr($data['letter'], ['{kompaniya}' => $row->company, '{lavozim}' => $row->role ?: $data['topic']]);
            $resume = $row->channel === 'hh' ? config('resume.resume') : $file;
            if (!(clone $entry)->where('status', 'draft')->update(['status' => 'sending', 'letter' => $letter, 'resume_ref' => $resume])) {
                continue;
            }
            try {
                if ($row->channel === 'hh') {
                    $hh->apply($row->destination, $resume, $letter);
                } else {
                    Mail::to($row->destination)->send(new ResumeMail($data['topic'], $letter, $pdf));
                }
            } catch (Throwable $error) {
                $note = str_starts_with($error->getMessage(), 'HH javobi: HTTP ') ? $error->getMessage() : 'Provayderdan tasdiq olinmadi.';
                $entry->update(['status' => 'review', 'note' => $note]);
                $check++;
                continue;
            }
            $entry->update(['status' => 'sent', 'sent_at' => now()]);
            $sent++;
        }
        return back()->with('notice', "$sent ta qabul qilindi. $check ta arizani tekshirish kerak.");
    }
}
