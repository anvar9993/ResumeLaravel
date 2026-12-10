<?php
// GET sahifani ko‘rsatadi. POST amallari CSRF tekshiruvidan o‘tadi.
use App\Http\Controllers\ApplicationController;
use Illuminate\Support\Facades\Route;

// Bosh sahifada manzillar, vakansiyalar va tarix turadi.
Route::get('/', [ApplicationController::class, 'index'])->name('home');
// HH API orqali vakansiyalarni olib kelamiz.
Route::post('/vacancies', [ApplicationController::class, 'vacancies'])->name('vacancies');
// Kompaniya saytlaridan manzillarni import qilamiz.
Route::post('/contacts', [ApplicationController::class, 'contacts'])->name('contacts');
// Emailga biriktiriladigan PDF faylni tanlaymiz.
Route::post('/resume', [ApplicationController::class, 'upload'])->name('upload');
// Faqat belgilangan arizalarni yuboramiz.
Route::post('/send', [ApplicationController::class, 'send'])->name('send');
