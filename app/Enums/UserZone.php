<?php

namespace App\Enums;

class UserZone
{
    public const PUNJAB = 'Punjab';
    public const HIMACHAL_PRADESH = 'Himachal Pradesh';

    public const PUNJAB_ZONES = [
        'North Punjab',
        'South East Punjab',
        'South West Punjab',
    ];

    public const HIMACHAL_PRADESH_ZONES = [
        'Kangra',
        'Mandi',
        'Shimla',
    ];

    public const STATE_ZONES = [
        self::PUNJAB => self::PUNJAB_ZONES,
        self::HIMACHAL_PRADESH => self::HIMACHAL_PRADESH_ZONES,
    ];

    /**
     * Get all state-to-zones mappings.
     *
     * @return array<string, array<string>>
     */
    public static function all(): array
    {
        return self::STATE_ZONES;
    }

    /**
     * Get allowed zones for a state (case-insensitive check).
     *
     * @param string|null $state
     * @return array<string>|null
     */
    public static function getZonesForState(?string $state): ?array
    {
        if (blank($state)) {
            return null;
        }

        $normalizedState = trim(strtolower($state));

        foreach (self::STATE_ZONES as $key => $zones) {
            if (trim(strtolower($key)) === $normalizedState) {
                return $zones;
            }
        }

        return null;
    }

    /**
     * Determine if a state requires a zone.
     *
     * @param string|null $state
     * @return bool
     */
    public static function isZoneRequiredForState(?string $state): bool
    {
        return self::getZonesForState($state) !== null;
    }

    /**
     * Determine if a zone is valid for a state.
     *
     * @param string|null $state
     * @param string|null $zone
     * @return bool
     */
    public static function isValidZoneForState(?string $state, ?string $zone): bool
    {
        $allowedZones = self::getZonesForState($state);

        if ($allowedZones === null) {
            return true;
        }

        if (blank($zone)) {
            return false;
        }

        return in_array($zone, $allowedZones, true);
    }
}
