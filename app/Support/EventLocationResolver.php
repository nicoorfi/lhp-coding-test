<?php

declare(strict_types=1);

namespace App\Support;

final class EventLocationResolver
{
    /**
     * @var array<string, array{label: string, latitude: float, longitude: float}>
     */
    private const LOCATIONS = [
        'new-york' => ['label' => 'New York, United States', 'latitude' => 40.7128, 'longitude' => -74.0060],
        'los-angeles' => ['label' => 'Los Angeles, United States', 'latitude' => 34.0522, 'longitude' => -118.2437],
        'chicago' => ['label' => 'Chicago, United States', 'latitude' => 41.8781, 'longitude' => -87.6298],
        'houston' => ['label' => 'Houston, United States', 'latitude' => 29.7604, 'longitude' => -95.3698],
        'phoenix' => ['label' => 'Phoenix, United States', 'latitude' => 33.4484, 'longitude' => -112.0740],
        'philadelphia' => ['label' => 'Philadelphia, United States', 'latitude' => 39.9526, 'longitude' => -75.1652],
        'san-antonio' => ['label' => 'San Antonio, United States', 'latitude' => 29.4241, 'longitude' => -98.4936],
        'san-diego' => ['label' => 'San Diego, United States', 'latitude' => 32.7157, 'longitude' => -117.1611],
        'dallas' => ['label' => 'Dallas, United States', 'latitude' => 32.7767, 'longitude' => -96.7970],
        'san-jose' => ['label' => 'San Jose, United States', 'latitude' => 37.3382, 'longitude' => -121.8863],
        'austin' => ['label' => 'Austin, United States', 'latitude' => 30.2672, 'longitude' => -97.7431],
        'san-francisco' => ['label' => 'San Francisco, United States', 'latitude' => 37.7749, 'longitude' => -122.4194],
        'seattle' => ['label' => 'Seattle, United States', 'latitude' => 47.6062, 'longitude' => -122.3321],
        'denver' => ['label' => 'Denver, United States', 'latitude' => 39.7392, 'longitude' => -104.9903],
        'boston' => ['label' => 'Boston, United States', 'latitude' => 42.3601, 'longitude' => -71.0589],
        'las-vegas' => ['label' => 'Las Vegas, United States', 'latitude' => 36.1699, 'longitude' => -115.1398],
        'miami' => ['label' => 'Miami, United States', 'latitude' => 25.7617, 'longitude' => -80.1918],
        'atlanta' => ['label' => 'Atlanta, United States', 'latitude' => 33.7490, 'longitude' => -84.3880],
        'washington-dc' => ['label' => 'Washington, United States', 'latitude' => 38.9072, 'longitude' => -77.0369],
        'nashville' => ['label' => 'Nashville, United States', 'latitude' => 36.1627, 'longitude' => -86.7816],
        'portland' => ['label' => 'Portland, United States', 'latitude' => 45.5152, 'longitude' => -122.6784],
        'new-orleans' => ['label' => 'New Orleans, United States', 'latitude' => 29.9511, 'longitude' => -90.0715],
        'toronto' => ['label' => 'Toronto, Canada', 'latitude' => 43.6532, 'longitude' => -79.3832],
        'montreal' => ['label' => 'Montreal, Canada', 'latitude' => 45.5019, 'longitude' => -73.5674],
        'vancouver' => ['label' => 'Vancouver, Canada', 'latitude' => 49.2827, 'longitude' => -123.1207],
        'calgary' => ['label' => 'Calgary, Canada', 'latitude' => 51.0447, 'longitude' => -114.0719],
        'ottawa' => ['label' => 'Ottawa, Canada', 'latitude' => 45.4215, 'longitude' => -75.6972],
        'edmonton' => ['label' => 'Edmonton, Canada', 'latitude' => 53.5461, 'longitude' => -113.4938],
        'quebec-city' => ['label' => 'Quebec City, Canada', 'latitude' => 46.8139, 'longitude' => -71.2080],
        'winnipeg' => ['label' => 'Winnipeg, Canada', 'latitude' => 49.8951, 'longitude' => -97.1384],
        'mexico-city' => ['label' => 'Mexico City, Mexico', 'latitude' => 19.4326, 'longitude' => -99.1332],
        'guadalajara' => ['label' => 'Guadalajara, Mexico', 'latitude' => 20.6597, 'longitude' => -103.3496],
        'monterrey' => ['label' => 'Monterrey, Mexico', 'latitude' => 25.6866, 'longitude' => -100.3161],
        'puebla' => ['label' => 'Puebla, Mexico', 'latitude' => 19.0414, 'longitude' => -98.2063],
        'tijuana' => ['label' => 'Tijuana, Mexico', 'latitude' => 32.5149, 'longitude' => -117.0382],
        'cancun' => ['label' => 'Cancun, Mexico', 'latitude' => 21.1619, 'longitude' => -86.8515],
        'merida' => ['label' => 'Merida, Mexico', 'latitude' => 20.9674, 'longitude' => -89.5926],
        'london' => ['label' => 'London, United Kingdom', 'latitude' => 51.5074, 'longitude' => -0.1278],
        'paris' => ['label' => 'Paris, France', 'latitude' => 48.8566, 'longitude' => 2.3522],
        'berlin' => ['label' => 'Berlin, Germany', 'latitude' => 52.5200, 'longitude' => 13.4050],
        'madrid' => ['label' => 'Madrid, Spain', 'latitude' => 40.4168, 'longitude' => -3.7038],
        'rome' => ['label' => 'Rome, Italy', 'latitude' => 41.9028, 'longitude' => 12.4964],
        'amsterdam' => ['label' => 'Amsterdam, Netherlands', 'latitude' => 52.3676, 'longitude' => 4.9041],
        'barcelona' => ['label' => 'Barcelona, Spain', 'latitude' => 41.3851, 'longitude' => 2.1734],
        'munich' => ['label' => 'Munich, Germany', 'latitude' => 48.1351, 'longitude' => 11.5820],
        'milan' => ['label' => 'Milan, Italy', 'latitude' => 45.4642, 'longitude' => 9.1900],
        'vienna' => ['label' => 'Vienna, Austria', 'latitude' => 48.2082, 'longitude' => 16.3738],
        'prague' => ['label' => 'Prague, Czechia', 'latitude' => 50.0755, 'longitude' => 14.4378],
        'lisbon' => ['label' => 'Lisbon, Portugal', 'latitude' => 38.7223, 'longitude' => -9.1393],
        'dublin' => ['label' => 'Dublin, Ireland', 'latitude' => 53.3498, 'longitude' => -6.2603],
        'copenhagen' => ['label' => 'Copenhagen, Denmark', 'latitude' => 55.6761, 'longitude' => 12.5683],
        'stockholm' => ['label' => 'Stockholm, Sweden', 'latitude' => 59.3293, 'longitude' => 18.0686],
        'oslo' => ['label' => 'Oslo, Norway', 'latitude' => 59.9139, 'longitude' => 10.7522],
        'helsinki' => ['label' => 'Helsinki, Finland', 'latitude' => 60.1699, 'longitude' => 24.9384],
        'brussels' => ['label' => 'Brussels, Belgium', 'latitude' => 50.8503, 'longitude' => 4.3517],
        'zurich' => ['label' => 'Zurich, Switzerland', 'latitude' => 47.3769, 'longitude' => 8.5417],
        'warsaw' => ['label' => 'Warsaw, Poland', 'latitude' => 52.2297, 'longitude' => 21.0122],
        'budapest' => ['label' => 'Budapest, Hungary', 'latitude' => 47.4979, 'longitude' => 19.0402],
        'athens' => ['label' => 'Athens, Greece', 'latitude' => 37.9838, 'longitude' => 23.7275],
        'lyon' => ['label' => 'Lyon, France', 'latitude' => 45.7640, 'longitude' => 4.8357],
        'hamburg' => ['label' => 'Hamburg, Germany', 'latitude' => 53.5511, 'longitude' => 9.9937],
        'manchester' => ['label' => 'Manchester, United Kingdom', 'latitude' => 53.4808, 'longitude' => -2.2426],
        'edinburgh' => ['label' => 'Edinburgh, United Kingdom', 'latitude' => 55.9533, 'longitude' => -3.1883],
        'frankfurt' => ['label' => 'Frankfurt, Germany', 'latitude' => 50.1109, 'longitude' => 8.6821],
        'krakow' => ['label' => 'Krakow, Poland', 'latitude' => 50.0647, 'longitude' => 19.9450],
        'porto' => ['label' => 'Porto, Portugal', 'latitude' => 41.1579, 'longitude' => -8.6291],
        'naples' => ['label' => 'Naples, Italy', 'latitude' => 40.8518, 'longitude' => 14.2681],
        'tokyo' => ['label' => 'Tokyo, Japan', 'latitude' => 35.6762, 'longitude' => 139.6503],
        'seoul' => ['label' => 'Seoul, South Korea', 'latitude' => 37.5665, 'longitude' => 126.9780],
        'singapore' => ['label' => 'Singapore', 'latitude' => 1.3521, 'longitude' => 103.8198],
        'sydney' => ['label' => 'Sydney, Australia', 'latitude' => -33.8688, 'longitude' => 151.2093],
        'melbourne' => ['label' => 'Melbourne, Australia', 'latitude' => -37.8136, 'longitude' => 144.9631],
        'dubai' => ['label' => 'Dubai, United Arab Emirates', 'latitude' => 25.2048, 'longitude' => 55.2708],
        'sao-paulo' => ['label' => 'Sao Paulo, Brazil', 'latitude' => -23.5505, 'longitude' => -46.6333],
        'buenos-aires' => ['label' => 'Buenos Aires, Argentina', 'latitude' => -34.6037, 'longitude' => -58.3816],
    ];

    /**
     * @var array<string, string>
     */
    private const TIMEZONES = [
        'new-york' => 'America/New_York',
        'los-angeles' => 'America/Los_Angeles',
        'chicago' => 'America/Chicago',
        'houston' => 'America/Chicago',
        'phoenix' => 'America/Phoenix',
        'philadelphia' => 'America/New_York',
        'san-antonio' => 'America/Chicago',
        'san-diego' => 'America/Los_Angeles',
        'dallas' => 'America/Chicago',
        'san-jose' => 'America/Los_Angeles',
        'austin' => 'America/Chicago',
        'san-francisco' => 'America/Los_Angeles',
        'seattle' => 'America/Los_Angeles',
        'denver' => 'America/Denver',
        'boston' => 'America/New_York',
        'las-vegas' => 'America/Los_Angeles',
        'miami' => 'America/New_York',
        'atlanta' => 'America/New_York',
        'washington-dc' => 'America/New_York',
        'nashville' => 'America/Chicago',
        'portland' => 'America/Los_Angeles',
        'new-orleans' => 'America/Chicago',
        'toronto' => 'America/Toronto',
        'montreal' => 'America/Toronto',
        'vancouver' => 'America/Vancouver',
        'calgary' => 'America/Edmonton',
        'ottawa' => 'America/Toronto',
        'edmonton' => 'America/Edmonton',
        'quebec-city' => 'America/Toronto',
        'winnipeg' => 'America/Winnipeg',
        'mexico-city' => 'America/Mexico_City',
        'guadalajara' => 'America/Mexico_City',
        'monterrey' => 'America/Monterrey',
        'puebla' => 'America/Mexico_City',
        'tijuana' => 'America/Tijuana',
        'cancun' => 'America/Cancun',
        'merida' => 'America/Merida',
        'london' => 'Europe/London',
        'paris' => 'Europe/Paris',
        'berlin' => 'Europe/Berlin',
        'madrid' => 'Europe/Madrid',
        'rome' => 'Europe/Rome',
        'amsterdam' => 'Europe/Amsterdam',
        'barcelona' => 'Europe/Madrid',
        'munich' => 'Europe/Berlin',
        'milan' => 'Europe/Rome',
        'vienna' => 'Europe/Vienna',
        'prague' => 'Europe/Prague',
        'lisbon' => 'Europe/Lisbon',
        'dublin' => 'Europe/Dublin',
        'copenhagen' => 'Europe/Copenhagen',
        'stockholm' => 'Europe/Stockholm',
        'oslo' => 'Europe/Oslo',
        'helsinki' => 'Europe/Helsinki',
        'brussels' => 'Europe/Brussels',
        'zurich' => 'Europe/Zurich',
        'warsaw' => 'Europe/Warsaw',
        'budapest' => 'Europe/Budapest',
        'athens' => 'Europe/Athens',
        'lyon' => 'Europe/Paris',
        'hamburg' => 'Europe/Berlin',
        'manchester' => 'Europe/London',
        'edinburgh' => 'Europe/London',
        'frankfurt' => 'Europe/Berlin',
        'krakow' => 'Europe/Warsaw',
        'porto' => 'Europe/Lisbon',
        'naples' => 'Europe/Rome',
        'tokyo' => 'Asia/Tokyo',
        'seoul' => 'Asia/Seoul',
        'singapore' => 'Asia/Singapore',
        'sydney' => 'Australia/Sydney',
        'melbourne' => 'Australia/Melbourne',
        'dubai' => 'Asia/Dubai',
        'sao-paulo' => 'America/Sao_Paulo',
        'buenos-aires' => 'America/Argentina/Buenos_Aires',
    ];

    public static function labelFor(?float $latitude, ?float $longitude): ?string
    {
        $key = self::nearestLocationKey($latitude, $longitude);

        return $key ? self::LOCATIONS[$key]['label'] : null;
    }

    public static function timezoneFor(?float $latitude, ?float $longitude): string
    {
        $key = self::nearestLocationKey($latitude, $longitude);

        return $key ? self::TIMEZONES[$key] ?? 'UTC' : 'UTC';
    }

    public static function displayAddress(?string $venue, ?float $latitude, ?float $longitude): string
    {
        return collect([$venue, self::labelFor($latitude, $longitude)])
            ->filter()
            ->join(', ');
    }

    /**
     * @return array<string, array{label: string, latitude: float, longitude: float, radius: float}>
     */
    public static function filterOptions(): array
    {
        return collect(['athens', 'london', 'new-york', 'paris', 'tokyo'])
            ->mapWithKeys(fn (string $key): array => [$key => [
                ...self::LOCATIONS[$key],
                'radius' => 0.75,
            ]])
            ->all();
    }

    /**
     * @return ?string
     */
    private static function nearestLocationKey(?float $latitude, ?float $longitude): ?string
    {
        if ($latitude === null || $longitude === null) {
            return null;
        }

        $nearestKey = null;
        $nearestDistance = null;

        foreach (self::LOCATIONS as $key => $location) {
            $distance = (($latitude - $location['latitude']) ** 2) + (($longitude - $location['longitude']) ** 2);

            if ($nearestDistance !== null && $distance >= $nearestDistance) {
                continue;
            }

            $nearestKey = $key;
            $nearestDistance = $distance;
        }

        return $nearestDistance !== null && $nearestDistance <= 4.0 ? $nearestKey : null;
    }
}
