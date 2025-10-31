<?php

namespace App\Services;

use IP2Location\Database;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class GeolocationService
{
    private Database $db;

    public function __construct(
        private ParameterBagInterface $param,
        private HttpClientInterface $httpClient,
    ) {
        $this->db = new Database($this->param->get('ip2location_bin'), Database::FILE_IO);
    }

    /**
     * Keep using the local IP2Location BIN database when you only need country info.
     */
    public function getCountryInfo(string $ip): ?array
    {
        $records = $this->db->lookup($ip, Database::ALL);

        if ($records) {
            return [
                'countryCode' => $records['countryCode'] ?? null,
                'countryName' => $records['countryName'] ?? null,
            ];
        }

        return null;
    }

    /**
     * NEW: Lookup via apiip.net
     * Example:
     *   https://apiip.net/api/check?ip=194.59.249.50&accessKey=API_KEY
     *
     * Returns a normalized payload compatible with the app needs.
     */
    public function lookup(Request $request): array
    {
        $ip = $request->getClientIp();
        if (!$ip) {
            return $this->getDefaultLocation();
        }

        // $accessKey = (string) $this->param->get('apiip_access_key');
        $accessKey = "36567114-3730-4374-9704-363b80e36123";
        if ($accessKey === '') {
            // If no API key configured, fall back to default.
            return $this->getDefaultLocation();
        }

        $endpoint = 'https://apiip.net/api/check';
        $query = [
            'ip'         => "$ip",
            'accessKey'  => $accessKey,
        ];

        try {
            $response = $this->httpClient->request('GET', $endpoint, [
                'query'   => $query,
                'timeout' => 5.0,
            ]);

            if (200 !== $response->getStatusCode()) {
                return $this->getDefaultLocation();
            }

            $data = $response->toArray(false);

            // Map fields from apiip.net to our normalized structure
            $code = strtoupper($data['countryCode'] ?? '');
            $name = $data['countryName'] ?? null;

            // Business rule: restrict to FR or MA, default to FR
            if (!in_array($code, ['FR', 'MA'], true)) {
                $code = 'FR';
                $name = 'France';
            }

            $currency = $this->inferCurrencyFromCountry($code, $data['currencyCode'] ?? null);

            return [
                'code'      => $code,
                'name'      => $name,
                'currency'  => $currency,
                'latitude'  => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                // Optional extras you may want downstream:
                // 'regionCode' => $data['regionCode'] ?? null,
                // 'regionName' => $data['regionName'] ?? null,
                // 'city'       => $data['city'] ?? null,
                // 'postalCode' => $data['postalCode'] ?? null,
            ];
        } catch (\Throwable $e) {
            // Network/parse error → graceful fallback
            return $this->getDefaultLocation();
        }
    }

    /**
     * OLD: Kept for backward-compat. Renamed from `lookup` → `lookupGeoplugin`.
     * Uses geoplugin.net (legacy).
     */
    public function lookupGeoplugin(Request $request): array
    {
        $ip = $request->getClientIp();
        $url = "http://www.geoplugin.net/php.gp?ip=" . $ip;

        $response = @file_get_contents($url);
        if ($response === false) {
            return $this->getDefaultLocation();
        }

        $geoData = @unserialize($response);
        if (!is_array($geoData)) {
            return $this->getDefaultLocation();
        }

        if (!empty($geoData['geoplugin_countryCode']) && !empty($geoData['geoplugin_countryName'])) {
            $code = strtoupper($geoData['geoplugin_countryCode']);

            if (!in_array($code, ['FR', 'MA'], true)) {
                $code = 'FR';
            }

            return [
                'code'      => $code,
                'name'      => $geoData['geoplugin_countryName'],
                'currency'  => $geoData['geoplugin_currencyCode'] ?? $this->inferCurrencyFromCountry($code),
                'latitude'  => $geoData['geoplugin_latitude'] ?? null,
                'longitude' => $geoData['geoplugin_longitude'] ?? null,
            ];
        }

        return $this->getDefaultLocation();
    }

    public function getDefaultLocation(): array
    {
        return [
            'code'      => 'FR',
            'name'      => 'France',
            'currency'  => 'EUR',
            'latitude'  => 46.2276,
            'longitude' => 2.2137,
        ];
        // return [
        //     'code' => 'MA',
        //     'name' => 'Maroc',
        //     'currency' => 'MAD',
        //     'latitude' => 31.7917,
        //     'longitude' => -7.0926,
        // ];
    }

    private function inferCurrencyFromCountry(string $countryCode, ?string $apiCurrency = null): string
    {
        if ($apiCurrency) {
            return strtoupper($apiCurrency);
        }

        return match (strtoupper($countryCode)) {
            'FR' => 'EUR',
            'MA' => 'MAD',
            default => 'EUR', // sensible default
        };
    }
}
