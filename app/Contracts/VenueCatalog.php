<?php

declare(strict_types=1);

namespace App\Contracts;

interface VenueCatalog
{
    public const SURFACES = [
        'Wood' => 'Kayu', 'Interlock' => 'Interlock', 'Vinyl' => 'Vinyl', 'Concrete' => 'Beton / semen',
        'Rubber' => 'Karet', 'Grass' => 'Rumput alami', 'Artificial turf' => 'Rumput sintetis', 'Other' => 'Lainnya',
    ];

    public const CONDITIONS = ['Good' => 'Baik', 'Fair' => 'Cukup', 'Poor' => 'Kurang baik'];

    public function allowsPanelCreation(bool $court): bool;

    public function createVenue(array $data): int;

    public function createCourt(int $venueId, array $data): int;
}
