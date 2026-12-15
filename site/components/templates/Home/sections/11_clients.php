<?php
/**
 * Sekce: Pro koho pracujeme na Homepage (DRY — načítá nastavení a loga klientů z O nás → Klienti)
 */
$aboutPage = page('about');
if (!$aboutPage) return;

$heading   = $aboutPage->clientsHeading()->or('Pro koho pracujeme')->value();
$theme     = $aboutPage->clientsTheme()->or('dark')->value();
$speed     = $aboutPage->clientsSpeed()->isNotEmpty() ? (int)$aboutPage->clientsSpeed()->value() : 44;
$showPause = $aboutPage->clientsShowPause()->isNotEmpty() ? $aboutPage->clientsShowPause()->toBool() : true;

$logos = [];
if ($aboutPage->clients()->isNotEmpty()) {
    foreach ($aboutPage->clients()->toStructure() as $client) {
        $logoFile = $client->logo()->toFile() ?? $aboutPage->file($client->logo()->value());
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
    'id'        => 'home-clients-heading'
]);
