<?php

namespace App\Libraries;

class CatalogIcons
{
    public static function forCategory(string $categoryName): string
    {
        $key = strtolower(trim($categoryName));

        return match (true) {
            str_contains($key, 'ac') || str_contains($key, 'hvac')         => 'bi-snow',
            str_contains($key, 'appliance')                                 => 'bi-plug',
            str_contains($key, 'carpentry') || str_contains($key, 'wood')   => 'bi-hammer',
            str_contains($key, 'electric')                                  => 'bi-lightning-charge',
            str_contains($key, 'paint') || str_contains($key, 'renovation') => 'bi-brush',
            str_contains($key, 'plumb')                                     => 'bi-droplet-half',
            str_contains($key, 'solar')                                     => 'bi-sun',
            default                                                         => 'bi-tools',
        };
    }

    public static function forService(string $serviceName, string $categoryName = ''): string
    {
        $key = strtolower(trim($serviceName));

        return match (true) {
            str_contains($key, 'leak') || str_contains($key, 'pipe')        => 'bi-droplet',
            str_contains($key, 'bathroom') || str_contains($key, 'kitchen') => 'bi-wrench-adjustable',
            str_contains($key, 'motor') || str_contains($key, 'tank')       => 'bi-moisture',
            str_contains($key, 'wiring') || str_contains($key, 'circuit')   => 'bi-lightning-charge',
            str_contains($key, 'fan') || str_contains($key, 'lighting')     => 'bi-lightbulb',
            str_contains($key, 'ups') || str_contains($key, 'inverter')     => 'bi-battery-charging',
            str_contains($key, 'servicing')                                 => 'bi-snow',
            str_contains($key, 'installation')                              => 'bi-box-seam',
            str_contains($key, 'gas') || str_contains($key, 'compressor')   => 'bi-fan',
            str_contains($key, 'door') || str_contains($key, 'lock')        => 'bi-door-closed',
            str_contains($key, 'furniture')                                 => 'bi-hammer',
            str_contains($key, 'painting')                                  => 'bi-paint-bucket',
            str_contains($key, 'damp') || str_contains($key, 'seepage')     => 'bi-shield-check',
            str_contains($key, 'washing')                                   => 'bi-disc',
            str_contains($key, 'refrigerator') || str_contains($key, 'freezer') => 'bi-thermometer-snow',
            default                                                         => self::forCategory($categoryName),
        };
    }
}
