<?php

namespace App\Services;

class LocationService
{
    protected ?array $provinces = null;

    protected ?array $municipalities = null;

    public function provinces(): array
    {
        return array_keys($this->provinceDistrictMap());
    }

    public function districts(?string $province = null): array
    {
        $map = $this->provinceDistrictMap();

        if ($province === null) {
            return $map;
        }

        return $map[$province] ?? [];
    }

    public function municipalities(?string $district = null): array
    {
        $map = $this->municipalityMap();

        if ($district === null) {
            return $map;
        }

        $districtData = $map[$district] ?? [];
        $entries = $districtData['municipalities'] ?? [];

        return array_values(array_map(
            static fn (array $entry): string => $entry['name'],
            $entries,
        ));
    }

    public function wards(string $district, string $municipality): array
    {
        $map = $this->municipalityMap();
        $districtData = $map[$district] ?? [];

        foreach ($districtData['municipalities'] ?? [] as $entry) {
            if ($entry['name'] === $municipality) {
                return $entry['wards'] ?? [];
            }
        }

        return [];
    }

    protected function provinceDistrictMap(): array
    {
        if ($this->provinces === null) {
            $this->provinces = json_decode(
                file_get_contents(resource_path('data/nepal-locations.json')),
                true,
            );
        }

        return $this->provinces;
    }

    protected function municipalityMap(): array
    {
        if ($this->municipalities === null) {
            $this->municipalities = json_decode(
                file_get_contents(resource_path('data/nepal-municipalities.json')),
                true,
            );
        }

        return $this->municipalities;
    }
}
