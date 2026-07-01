<?php

use Symfony\Component\DomCrawler\Crawler;

require __DIR__ . '/vendor/autoload.php';

$pdo = new PDO(
    'mysql:host=localhost;dbname=pentest;charset=utf8mb4',
    'root',
    '',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

$insert = $pdo->prepare("
    INSERT IGNORE INTO domains (domain, date)
    VALUES (?, ?)
");

$start = new DateTime('2006-02-01');
$end = new DateTime('yesterday');

while ($start <= $end) {

    $url = sprintf(
        'https://whoistory.com/%s/',
        $start->format('Y/m/d')
    );

    echo "Parsing {$url}\n";

    $html = @file_get_contents($url);

    if ($html === false) {
        echo "Failed\n";

        $start->modify('+1 day');
        continue;
    }

    $crawler = new Crawler($html);
    $domains = [];
    $crawler->filter('.left a')->each(function (Crawler $node, $i) use (&$domains) {
        if('backlink'!==$node->attr('class')){
            $domains[]= $node->text();
        }

    });

    foreach ($domains as $domain) {
        $insert->execute([
            strtolower($domain),$start->format("Y-m-d")
        ]);
    }

    echo "Inserted: " . count($domains) . PHP_EOL;

    sleep(rand(2,5));

    $start->modify('+1 day');
}

echo "Done\n";