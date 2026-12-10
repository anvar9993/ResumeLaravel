{{-- Bir foydalanuvchili mahalliy dastur bosh sahifasi. --}}
<!doctype html>
<html lang="uz"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Ish arizalarim</title>
<style>
body{font:16px system-ui;color:#193348;background:#f4f7fa;max-width:1050px;margin:2rem auto;padding:0 1rem}form{background:white;padding:1rem;margin:1rem 0}label,textarea{display:block;margin:.5rem 0}textarea{width:95%}button{padding:.5rem 1rem;cursor:pointer}td,th{text-align:left;padding:.5rem;border-bottom:1px solid #dedede}section{overflow:auto}a{color:#12618a}
</style>
<h1>Ish arizalarim</h1>
{{-- Amal natijasi va formadagi xatolarni ko‘rsatamiz. --}}
<p role="status">{{ session('notice') }}</p>
@foreach ($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
{{-- Foydalanuvchi Toshkent bo‘yicha qidiruv iborasini tanlaydi. --}}
<form method="post" action="{{ route('vacancies') }}">@csrf
<label>HH qidiruvi <input name="query" value="Qlik Sense" required></label><button>Vakansiyalarni topish</button></form>
{{-- Har qatordagi saytni kontakt importiga beramiz. --}}
<form method="post" action="{{ route('contacts') }}">@csrf
<label>Kompaniya saytlari (har qatorda bitta HTTPS havola)<textarea name="sites" required></textarea></label><button>Email topish</button></form>
{{-- Yopiq papkaga PDF yuklaymiz. --}}
<form method="post" enctype="multipart/form-data" action="{{ route('upload') }}">@csrf
<label>Rezyume (PDF, 5 MB gacha) <input type="file" name="resume" accept="application/pdf" required></label><button>PDF saqlash</button>
@if(session('pdf'))<small>Bu sessiya uchun PDF tanlangan.</small>@endif</form>
{{-- Har bir qatorni, xat mavzusi va matnini yuborishdan oldin ko‘rib chiqamiz. --}}
<form method="post" action="{{ route('send') }}">@csrf
<section><table><thead><tr><th>Tanlash</th><th>Kompaniya / lavozim</th><th>Qayerga</th><th>Holat</th></tr></thead><tbody>
@forelse($targets as $row)
<tr><td>@if($row->status === 'draft')<input type="checkbox" name="ids[]" value="{{ $row->id }}" aria-label="{{ $row->company }} {{ $row->destination }}">@endif</td>
<td>{{ $row->company }}<br>{{ $row->role }}</td><td><a href="{{ $row->source }}" target="_blank" rel="noreferrer">{{ $row->channel === 'hh' ? 'HH #'.$row->destination : $row->destination }}</a>@if($row->channel === 'email')<br><small>{{ \App\Services\CompanyContacts::label($row->destination) }}</small>@endif</td>
<td>{{ ['draft'=>'Tayyor','sending'=>'Jarayonda','review'=>'Tekshiring','sent'=>'Qabul qilindi'][$row->status] }} {{ $row->sent_at }} {{ $row->note }}</td></tr>
@empty<tr><td colspan="4">Avval vakansiya yoki email toping.</td></tr>@endforelse
</tbody></table></section>
<label>Email mavzusi va standart lavozim <input name="topic" value="{{ old('topic','BI-analitik') }}" required></label>
<label>Xat matni <textarea rows="6" name="letter" required>{{ old('letter',"Assalomu alaykum!\n\n{kompaniya} jamoasida {lavozim} yo‘nalishida ishlashga qiziqaman. Qlik Sense’da hisobot va dashboardlar yaratish tajribam bor. Rezyumemni ko‘rib chiqishingizni so‘rayman.\n\nHurmat bilan, Anvar Mamatov") }}</textarea></label>
<p>{kompaniya} va {lavozim} har bir ariza uchun almashtiriladi.</p><button>Tanlanganlarga yuborish</button></form>
{{-- Keyingi natijalar sahifasiga o‘tamiz. --}}
@if($targets->previousPageUrl())<a href="{{ $targets->previousPageUrl() }}">Oldingi</a>@endif
@if($targets->nextPageUrl())<a href="{{ $targets->nextPageUrl() }}">Keyingi</a>@endif
</html>
