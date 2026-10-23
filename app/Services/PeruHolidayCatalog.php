<?php

namespace App\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PeruHolidayCatalog
{
    /**
     * @return array{entries: array<int, array{date:string, description:string}>, origin: string}
     */
    public function forYear(int $year): array
    {
        try {
            return [
                'entries' => $this->fromNagerApi($year),
                'origin' => 'api',
            ];
        } catch (RuntimeException) {
            $fallback = config('peru_holidays.fallback_years.'.$year);

            if (! is_array($fallback) || $fallback === []) {
                throw new RuntimeException("No se pudo obtener feriados de Perú para {$year} desde la API ni desde respaldo local.");
            }

            return [
                'entries' => array_values($fallback),
                'origin' => 'fallback',
            ];
        }
    }

    /**
     * @return array<int, array{date:string, description:string}>
     */
    private function fromNagerApi(int $year): array
    {
        $baseUrl = rtrim((string) config('peru_holidays.nager.base_url'), '/');
        $country = (string) config('peru_holidays.country_code', 'PE');
        $timeout = (int) config('peru_holidays.nager.timeout', 12);

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->get("{$baseUrl}/PublicHolidays/{$year}/{$country}")
                ->throw();
        } catch (RequestException $exception) {
            throw new RuntimeException('La API de feriados no respondió correctamente.', 0, $exception);
        }

        $payload = $response->json();

        if (! is_array($payload) || $payload === []) {
            throw new RuntimeException("La API no devolvió feriados para {$year}.");
        }

        $entries = [];

        foreach ($payload as $item) {
            if (! is_array($item) || empty($item['date'])) {
                continue;
            }

            $types = $item['types'] ?? [];
            if (is_array($types) && $types !== [] && ! in_array('Public', $types, true)) {
                continue;
            }

            $description = trim((string) ($item['localName'] ?? $item['name'] ?? 'Feriado'));
            if ($description === '') {
                $description = 'Feriado';
            }

            $entries[] = [
                'date' => (string) $item['date'],
                'description' => $description,
            ];
        }

        if ($entries === []) {
            throw new RuntimeException("No se encontraron feriados públicos procesables para {$year}.");
        }

        usort($entries, fn (array $a, array $b) => strcmp($a['date'], $b['date']));

        return $entries;
    }
}
