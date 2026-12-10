<?php
// Kompaniya saytining ochiq sahifalaridan e’lon qilingan email manzillarini topamiz.
namespace App\Services;

use DOMDocument;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use RuntimeException;

class CompanyContacts
{
    // HTTPS orqali ommaviy IPv4 manziliga bog‘lanamiz va yuklama hajmini cheklaymiz.
    private function page(Uri $url): string
    {
        $host = $url->getHost();
        $ip = gethostbyname($host);
        if ($url->getScheme() !== 'https' || $url->getPort() || $url->getUserInfo()
            || !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)) {
            throw new RuntimeException('Ochiq HTTPS sayt manzilini kiriting.');
        }
        $body = '';
        $curl = curl_init((string) $url);
        curl_setopt_array($curl, [
            CURLOPT_PROXY => '', CURLOPT_RESOLVE => ["$host:443:$ip"], CURLOPT_TIMEOUT => 5,
            CURLOPT_USERAGENT => 'ResumeDesk/1.0', CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_WRITEFUNCTION => function ($handle, $chunk) use (&$body) {
                if (strlen($body) + strlen($chunk) > 1500000) {
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        if (!curl_exec($curl) || curl_getinfo($curl, CURLINFO_RESPONSE_CODE) !== 200) {
            throw new RuntimeException('Sahifa ochilmadi. Yakuniy HTTPS havolasini kiriting.');
        }
        return $body;
    }

    // E’lon qilingan manzil nomiga qarab HR va umumiy pochta qutilarini belgilaymiz.
    public static function label(string $email): string
    {
        $name = strtolower(explode('@', $email)[0]);
        if (preg_match('/^(hr|jobs?|careers?|recruit|vacanc|kadr|personal)/', $name)) {
            return 'HR / vakansiya';
        }
        return in_array($name, ['info', 'contact', 'office', 'hello'], true) ? 'Umumiy manzil' : 'Boshqa manzil';
    }

    // Boshlang‘ich sahifa va shu domendagi to‘rttagacha aloqa yoki karyera sahifasini ko‘ramiz.
    public function find(string $address): array
    {
        $start = new Uri($address);
        $pages = [(string) $start];
        $found = [];
        for ($i = 0; $i < count($pages); $i++) {
            try {
                $html = $this->page(new Uri($pages[$i]));
            } catch (RuntimeException $error) {
                if ($i === 0) { throw $error; }
                continue;
            }
            $dom = new DOMDocument();
            if (!@$dom->loadHTML($html, LIBXML_NONET)) { continue; }
            $content = $dom->textContent;
            foreach ($dom->getElementsByTagName('a') as $link) {
                $href = trim($link->getAttribute('href'));
                if (str_starts_with(strtolower($href), 'mailto:')) {
                    $content .= ' '.rawurldecode(explode('?', substr($href, 7))[0]);
                } elseif ($i === 0 && count($pages) < 5 && preg_match('/contact|career|vacanc|kontakt|aloqa|karyera|vakansi|контакт|карьер|ваканс/iu', $href.' '.$link->textContent)) {
                    try { $next = UriResolver::resolve($start, new Uri($href))->withFragment(''); }
                    catch (\InvalidArgumentException) { continue; }
                    if ($next->getHost() === $start->getHost() && !in_array((string) $next, $pages, true)) {
                        $pages[] = (string) $next;
                    }
                }
            }
            preg_match_all('/[a-z0-9._%+\-]+@[a-z0-9.-]+\.[a-z]{2,}/i', $content, $matches);
            foreach ($matches[0] as $email) {
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $found[strtolower($email)] = $pages[$i];
                }
            }
        }
        return $found;
    }
}
