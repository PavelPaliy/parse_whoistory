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

try{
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


        $chunks = array_chunk($domains, 100);

        $totalInserted = 0;

        foreach ($chunks as $chunk) {

            $placeholders = [];
            $values = [];

            foreach ($chunk as $domain) {
                $placeholders[] = '(?, ?)';
                $values[] = $domain;
                $values[] = $start->format('Y-m-d');
            }

            $sql = "INSERT IGNORE INTO domains (domain, date) VALUES " . implode(',', $placeholders);

            $stmt = $pdo->prepare($sql);
            $stmt->execute($values);
            sleep(5);
            $totalInserted += count($chunk);
        }

        echo "Inserted: {$totalInserted}" . PHP_EOL;


        $start->modify('+1 day');
    }

    echo "Done\n";
}catch (\Throwable $e){
    $message = sprintf(
        "[%s] %s, line: %s, file: %s, code:%s%s",
        date('Y-m-d H:i:s'),
        $e->getMessage(),
        $e->getLine(),
        $e->getFile(),
        $e->getCode(),
        PHP_EOL
    );

    file_put_contents(
        __DIR__ . '/errors.log',
        $message,
        FILE_APPEND
    );

    echo "ERROR: {$message}";
}

