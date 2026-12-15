<?php
/**
 * Sekce: Napsali o nás na Homepage (plně řiditelná z Panelu → Home → Tým & Důvěra)
 */
$heading   = $page->recognitionHeading()->or('Napsali o nás')->value();
$theme     = $page->recognitionTheme()->or('invert')->value();
$speed     = $page->recognitionSpeed()->isNotEmpty() ? (int)$page->recognitionSpeed()->value() : 44;
$showPause = $page->recognitionShowPause()->isNotEmpty() ? $page->recognitionShowPause()->toBool() : true;

$logos = [];
$uploadedLogos = $page->recognitionLogos()->isNotEmpty() ? $page->recognitionLogos()->toFiles() : null;

if ($uploadedLogos && $uploadedLogos->isNotEmpty()) {
    foreach ($uploadedLogos as $l) {
        $logos[] = [
            'src'        => $l->url(),
            'name'       => $l->alt()->or($l->name())->value(),
            'filterMode' => 'auto'
        ];
    }
}

echo snippet('sections/LogoTicker', [
    'heading'   => $heading,
    'logos'     => $logos,
    'theme'     => $theme,
    'speed'     => $speed,
    'showPause' => $showPause,
    'id'        => 'home-recognition-heading'
]);
