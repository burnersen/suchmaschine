<?php defined('SM_VERSION') || exit;
/* Werkzeug „Einheiten“: Einheiten und ihre Umrechnung */

/** Einheit => [Gruppe, Faktor zur Grundeinheit, Anzeige] */
function smUnits(): array
{
    $u = [];
    $add = function (string $g, array $names, float $f, string $show) use (&$u) { foreach ($names as $n) $u[$n] = [$g, $f, $show]; };
    // Länge (Meter)
    $add('len', ['mm', 'millimeter'], 0.001, 'mm');
    $add('len', ['cm', 'zentimeter', 'centimeter'], 0.01, 'cm');
    $add('len', ['dm', 'dezimeter'], 0.1, 'dm');
    $add('len', ['m', 'meter', 'metre', 'meters'], 1, 'm');
    $add('len', ['km', 'kilometer', 'kilometre', 'kilometers'], 1000, 'km');
    $add('len', ['in', 'inch', 'inches', 'zoll', '"'], 0.0254, 'in');
    $add('len', ['ft', 'foot', 'feet', 'fuß', 'fuss'], 0.3048, 'ft');
    $add('len', ['yd', 'yard', 'yards'], 0.9144, 'yd');
    $add('len', ['mi', 'mile', 'miles', 'meile', 'meilen'], 1609.344, 'mi');
    $add('len', ['nmi', 'seemeile', 'seemeilen', 'nautical mile', 'nautical miles'], 1852, 'nmi');
    // Gewicht (Kilogramm)
    $add('mass', ['mg', 'milligramm', 'milligram'], 1e-6, 'mg');
    $add('mass', ['g', 'gramm', 'gram', 'grams'], 0.001, 'g');
    $add('mass', ['kg', 'kilo', 'kilogramm', 'kilogram', 'kilograms'], 1, 'kg');
    $add('mass', ['t', 'tonne', 'tonnen', 'ton', 'tons'], 1000, 't');
    $add('mass', ['oz', 'unze', 'unzen', 'ounce', 'ounces'], 0.028349523125, 'oz');
    $add('mass', ['lb', 'lbs', 'pound-mass', 'pounds-mass'], 0.45359237, 'lb');
    $add('mass', ['st', 'stone'], 6.35029318, 'st');
    // Datenmengen (Byte)
    $add('data', ['bit', 'bits'], 0.125, 'bit');
    $add('data', ['kbit', 'kilobit'], 125, 'kbit');
    $add('data', ['mbit', 'megabit'], 125000, 'Mbit');
    $add('data', ['gbit', 'gigabit'], 125000000, 'Gbit');
    $add('data', ['b', 'byte', 'bytes'], 1, 'B');
    $add('data', ['kb', 'kilobyte', 'kilobytes'], 1e3, 'kB');
    $add('data', ['mb', 'megabyte', 'megabytes'], 1e6, 'MB');
    $add('data', ['gb', 'gigabyte', 'gigabytes'], 1e9, 'GB');
    $add('data', ['tb', 'terabyte', 'terabytes'], 1e12, 'TB');
    $add('data', ['pb', 'petabyte', 'petabytes'], 1e15, 'PB');
    $add('data', ['kib', 'kibibyte'], 1024, 'KiB');
    $add('data', ['mib', 'mebibyte'], 1048576, 'MiB');
    $add('data', ['gib', 'gibibyte'], 1073741824, 'GiB');
    $add('data', ['tib', 'tebibyte'], 1099511627776, 'TiB');
    // Volumen (Liter)
    $add('vol', ['ml', 'milliliter'], 0.001, 'ml');
    $add('vol', ['cl', 'zentiliter'], 0.01, 'cl');
    $add('vol', ['dl', 'deziliter'], 0.1, 'dl');
    $add('vol', ['l', 'liter', 'litre', 'liters'], 1, 'l');
    $add('vol', ['m3', 'm³', 'kubikmeter'], 1000, 'm³');
    $add('vol', ['gal', 'gallon', 'gallons', 'gallone', 'gallonen'], 3.785411784, 'gal');
    $add('vol', ['qt', 'quart'], 0.946352946, 'qt');
    $add('vol', ['pt', 'pint', 'pints'], 0.473176473, 'pt');
    $add('vol', ['cup', 'cups', 'tasse', 'tassen'], 0.2365882365, 'cup');
    $add('vol', ['floz', 'fl oz', 'fluid ounce'], 0.0295735295625, 'fl oz');
    // Geschwindigkeit (Meter pro Sekunde)
    $add('speed', ['m/s', 'mps'], 1, 'm/s');
    $add('speed', ['km/h', 'kmh', 'kph', 'stundenkilometer'], 1 / 3.6, 'km/h');
    $add('speed', ['mph'], 0.44704, 'mph');
    $add('speed', ['kn', 'knoten', 'knot', 'knots'], 1852 / 3600, 'kn');
    // Fläche (Quadratmeter)
    $add('area', ['cm2', 'cm²'], 1e-4, 'cm²');
    $add('area', ['m2', 'm²', 'qm', 'quadratmeter'], 1, 'm²');
    $add('area', ['ha', 'hektar', 'hectare', 'hectares'], 1e4, 'ha');
    $add('area', ['km2', 'km²', 'quadratkilometer'], 1e6, 'km²');
    $add('area', ['ft2', 'ft²', 'sqft'], 0.09290304, 'ft²');
    $add('area', ['acre', 'acres'], 4046.8564224, 'acre');
    // Zeit (Sekunden)
    $add('time', ['ms', 'millisekunden', 'milliseconds'], 0.001, 'ms');
    $add('time', ['s', 'sek', 'sekunde', 'sekunden', 'sec', 'second', 'seconds'], 1, 's');
    $add('time', ['min', 'minute', 'minuten', 'minutes'], 60, 'min');
    $add('time', ['h', 'std', 'stunde', 'stunden', 'hour', 'hours'], 3600, 'h');
    $add('time', ['tag', 'tage', 'tagen', 'd', 'day', 'days'], 86400, t('Tage'));
    $add('time', ['woche', 'wochen', 'week', 'weeks'], 604800, t('Wochen'));
    $add('time', ['jahr', 'jahre', 'jahren', 'year', 'years'], 31557600, t('Jahre'));
    // Temperatur (eigene Formeln)
    foreach (['c' => '°C', '°c' => '°C', 'celsius' => '°C', 'grad' => '°C', 'grad celsius' => '°C', 'f' => '°F', '°f' => '°F', 'fahrenheit' => '°F', 'k' => 'K', 'kelvin' => 'K'] as $n => $s) {
        $u[$n] = ['temp', 0, $s];
    }
    return $u;
}

function smCardUnit(float $v, string $from, string $to): ?array
{
    $u = smUnits();
    $from = trim(mb_strtolower($from));
    $to = trim(mb_strtolower($to));
    if (!isset($u[$from], $u[$to]) || $u[$from][0] !== $u[$to][0]) return null;
    [$g, $ff, $fs] = $u[$from];
    [, $tf, $ts] = $u[$to];
    if ($g === 'temp') {
        $c = $fs === '°C' ? $v : ($fs === '°F' ? ($v - 32) * 5 / 9 : $v - 273.15);
        $r = $ts === '°C' ? $c : ($ts === '°F' ? $c * 9 / 5 + 32 : $c + 273.15);
    } else {
        $r = $v * $ff / $tf;
    }
    return ['type' => 'unit', 'value' => $v, 'from' => $fs, 'to' => $ts, 'result' => $r, 'group' => $g];
}
