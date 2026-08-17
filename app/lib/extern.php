<?php
// Integrarea de informatii din surse externe. Continutul este descarcat
// server-side, parsat si remodelat in structuri proprii (nu URL/iframe),
// apoi tinut intr-un cache local pe disc ca sa nu depindem de sursa la
// fiecare cerere (si sa functioneze si pe hosting cu trafic extern limitat).

function extern_cache_get(string $key, int $ttl): ?string
{
    $file = sys_get_temp_dir() . '/arena_cache_' . md5($key);
    if (file_exists($file) && time() - filemtime($file) < $ttl) {
        return file_get_contents($file) ?: null;
    }
    return null;
}

function extern_cache_put(string $key, string $value): void
{
    @file_put_contents(sys_get_temp_dir() . '/arena_cache_' . md5($key), $value);
}

function extern_fetch(string $url, int $ttl = 1800): ?string
{
    $cached = extern_cache_get($url, $ttl);
    if ($cached !== null) {
        return $cached;
    }
    $ctx = stream_context_create(['http' => ['timeout' => 6, 'user_agent' => 'ArenaBot/1.0']]);
    $body = @file_get_contents($url, false, $ctx);
    if ($body === false) {
        // Sursa e picata: intoarcem ultima versiune din cache, oricat de veche.
        return extern_cache_get($url, PHP_INT_MAX);
    }
    extern_cache_put($url, $body);
    return $body;
}

// Stiri sportive dintr-un flux RSS public, parsate cu SimpleXML si
// transformate in array-uri proprii afisate cu template-urile aplicatiei.
function stiri_sportive(int $limit = 10): array
{
    $xmlRaw = extern_fetch('https://www.digisport.ro/rss');
    if (!$xmlRaw) {
        return [];
    }
    $xml = @simplexml_load_string($xmlRaw, 'SimpleXMLElement', LIBXML_NOCDATA);
    if (!$xml || empty($xml->channel->item)) {
        return [];
    }
    $stiri = [];
    foreach ($xml->channel->item as $item) {
        $stiri[] = [
            'titlu'     => trim((string)$item->title),
            'descriere' => mb_substr(trim(strip_tags((string)$item->description)), 0, 220),
            'link'      => trim((string)$item->link),
            'data'      => (string)$item->pubDate ? date('d.m.Y H:i', strtotime((string)$item->pubDate)) : '',
        ];
        if (count($stiri) >= $limit) {
            break;
        }
    }
    return $stiri;
}

// Prognoza meteo (Open-Meteo, API public fara cheie) pentru locatia si
// perioada unei competitii — JSON parsat si remodelat in structura proprie.
function meteo_pentru_competitie(array $competitie): array
{
    // Doar pentru competitii viitoare/apropiate; API-ul acopera ~16 zile.
    $start = strtotime($competitie['data_start']);
    if ($start === false || $start < strtotime('today') || $start > strtotime('+15 days')) {
        return [];
    }
    $geoRaw = extern_fetch('https://geocoding-api.open-meteo.com/v1/search?count=1&language=ro&name=' . urlencode($competitie['locatie']), 86400);
    $geo = $geoRaw ? json_decode($geoRaw, true) : null;
    if (empty($geo['results'][0])) {
        return [];
    }
    $lat = $geo['results'][0]['latitude'];
    $lon = $geo['results'][0]['longitude'];
    $meteoRaw = extern_fetch(
        "https://api.open-meteo.com/v1/forecast?latitude=$lat&longitude=$lon"
        . '&daily=temperature_2m_max,temperature_2m_min,weathercode&timezone=auto'
        . '&start_date=' . $competitie['data_start'] . '&end_date=' . $competitie['data_sfarsit'], 3600
    );
    $meteo = $meteoRaw ? json_decode($meteoRaw, true) : null;
    if (empty($meteo['daily']['time'])) {
        return [];
    }
    $coduri = [
        0 => 'senin', 1 => 'predominant senin', 2 => 'parțial noros', 3 => 'noros',
        45 => 'ceață', 51 => 'burniță', 61 => 'ploaie slabă', 63 => 'ploaie',
        65 => 'ploaie puternică', 80 => 'averse', 95 => 'furtună',
    ];
    $zile = [];
    foreach ($meteo['daily']['time'] as $i => $data) {
        $zile[] = [
            'zi'        => date('d.m', strtotime($data)),
            'temp_max'  => $meteo['daily']['temperature_2m_max'][$i],
            'temp_min'  => $meteo['daily']['temperature_2m_min'][$i],
            'descriere' => $coduri[$meteo['daily']['weathercode'][$i]] ?? 'variabil',
        ];
    }
    return $zile;
}
