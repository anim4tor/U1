<?php
/**
 * Sekce: Pro koho pracujeme na O nás (plně řiditelná z Panelu → O nás → Klienti)
 */
$heading   = $page->clientsHeading()->or('Pro koho pracujeme')->value();
$theme     = $page->clientsTheme()->or('dark')->value();
$speed     = $page->clientsSpeed()->isNotEmpty() ? (int)$page->clientsSpeed()->value() : 44;
$showPause = $page->clientsShowPause()->isNotEmpty() ? $page->clientsShowPause()->toBool() : true;

$logos = [];
if ($page->clients()->isNotEmpty()) {
    foreach ($page->clients()->toStructure() as $client) {
        $logoFile = $client->logo()->toFile() ?? $page->file($client->logo()->value());
        if ($logoFile) {
            $logos[] = [
                'src'        => $logoFile->url(),
                'name'       => $client->name()->or($logoFile->alt()->or($logoFile->name()))->value(),
                'filterMode' => $client->filterMode()->or('auto')->value()
            ];
        }
    }
}

echo snippet('sections/LogoTicker', [
    'heading'   => $heading,
    'logos'     => $logos,
    'theme'     => $theme,
    'speed'     => $speed,
    'showPause' => $showPause,
    'id'        => 'about-clients-heading'
]);
