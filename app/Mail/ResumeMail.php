<?php
// Tasdiqlangan matn va tanlangan PDF fayldan alohida xat tuzamiz.
namespace App\Mail;

use Illuminate\Mail\Mailable;

class ResumeMail extends Mailable
{
    // Controller bergan mavzu, xat va rezyume yo‘lini qabul qilamiz.
    public function __construct(public string $topic, public string $letter, private string $pdf) {}

    // Oddiy matnli xatga PDF nusxasini biriktiramiz.
    public function build(): self
    {
        return $this->subject($this->topic)->text('letter')
            ->attach($this->pdf, ['as' => 'Resume.pdf', 'mime' => 'application/pdf']);
    }
}
