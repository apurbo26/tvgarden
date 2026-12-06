<?php

$jsonUrl = 'https://raw.githubusercontent.com/famelack/famelack-data/refs/heads/main/tv/countries/in.json';
$outputFile = __DIR__ . '/playlist.m3u';

$languageMap = [
    'ben' => 'Bengali',
    'hin' => 'Hindi',
    'tam' => 'Tamil',
    'tel' => 'Telugu',
    'mal' => 'Malayalam',
    'mar' => 'Marathi',
    'pan' => 'Punjabi',
    'guj' => 'Gujarati',
    'kan' => 'Kannada',
    'ori' => 'Odia',
    'urd' => 'Urdu',
    'eng' => 'English',
    'asm' => 'Assamese',
    'bho' => 'Bhojpuri',
    'nep' => 'Nepali',
    'san' => 'Sanskrit',
];

$context = stream_context_create([
    'http' => [
        'timeout' => 30,
        'user_agent' => 'Mozilla/5.0 (compatible; M3UGenerator/1.0)'
    ]
]);

$jsonContent = @file_get_contents($jsonUrl, false, $context);
if ($jsonContent === false) {
    fwrite(STDERR, "Error: Failed to fetch JSON from {$jsonUrl}\n");
    exit(1);
}

$channels = json_decode($jsonContent, true);
if (json_last_error() !== JSON_ERROR_NONE || !is_array($channels)) {
    fwrite(STDERR, "Error: Invalid JSON format - " . json_last_error_msg() . "\n");
    exit(1);
}

$m3uLines = ["#EXTM3U"];
$addedEntries = 0;

foreach ($channels as $channel) {
    $name = trim($channel['name'] ?? 'Unknown Channel');
    $tvgId = trim((string)($channel['nanoid'] ?? ''));

    $langCode = '';
    if (!empty($channel['languages']) && is_array($channel['languages'])) {
        $langCode = strtolower(trim((string)$channel['languages'][0]));
    }

    if ($langCode !== '' && isset($languageMap[$langCode])) {
        $groupTitle = $languageMap[$langCode];
    } elseif ($langCode !== '') {
        $groupTitle = strtoupper($langCode);
    } else {
        $groupTitle = 'Other';
    }

    $streams = $channel['sources']['streams'] ?? [];
    if (!is_array($streams) || empty($streams)) {
        continue;
    }

    $validStreams = array_values(array_filter($streams, function ($url) {
        return is_string($url) && trim($url) !== '';
    }));

    $totalStreams = count($validStreams);
    foreach ($validStreams as $index => $streamUrl) {
        $displayName = $totalStreams > 1
            ? "{$name} (Stream " . ($index + 1) . ")"
            : $name;

        $safeName = str_replace(["\r", "\n"], '', $displayName);
        $safeGroup = str_replace(["\r", "\n", '"'], '', $groupTitle);
        $safeId = str_replace(["\r", "\n", '"'], '', $tvgId);

        $m3uLines[] = sprintf(
            '#EXTINF:-1 tvg-id="%s" group-title="%s",%s',
            $safeId,
            $safeGroup,
            $safeName
        );
        $m3uLines[] = trim($streamUrl);
        $addedEntries++;
    }
}

$m3uContent = implode("\n", $m3uLines) . "\n";

if (file_put_contents($outputFile, $m3uContent) === false) {
    fwrite(STDERR, "Error: Failed to write {$outputFile}\n");
    exit(1);
}

echo "Successfully generated {$outputFile} with {$addedEntries} stream entries across categories.\n";
