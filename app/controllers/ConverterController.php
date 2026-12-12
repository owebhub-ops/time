<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\CityRepository;
use App\Repositories\TimezoneRepository;
use App\Services\TimezoneService;
use InvalidArgumentException;

final class ConverterController extends BaseController
{
    /**
     * Map a token (IANA name or city slug) to a canonical IANA name.
     * City slugs let URLs like /convert/.../to/new-york work too.
     */
    public static function resolveToken(string $token, CityRepository $cities): ?string
    {
        $token = trim(rawurldecode($token));
        $iana = TimezoneService::resolve($token);
        if ($iana !== null) {
            return $iana;
        }
        $city = $cities->bySlug(strtolower($token));
        return $city !== null ? TimezoneService::resolve($city['iana_timezone']) : null;
    }

    public function show(): string
    {
        $cities = new CityRepository();
        $tzList = (new TimezoneRepository())->all();
        $from = (string) config('time.defaults.convert_from', 'Asia/Kolkata');
        $to = (array) config('time.defaults.convert_to', ['America/Los_Angeles', 'Europe/London']);

        $nowWall = (new \DateTimeImmutable('now', new \DateTimeZone($from)))->format('Y-m-d\TH:i');
        $result = $this->convert($nowWall, $from, $to);

        return $this->renderConvert([
            'fromIana'   => $from,
            'toIanas'    => $to,
            'localWall'  => $nowWall,
            'result'     => $result,
            'permalink'  => TimezoneService::buildPermalink($nowWall, $from, $to),
            'timezoneList' => $tzList,
            'cityList'   => $cities->featured(30),
            'warnings'   => $result['warnings'] ?? [],
            'errors'     => [],
        ]);
    }

    /** GET /convert/{rest:.+} — e.g. 2026-06-15T15:00@Asia/Kolkata/to/America/Los_Angeles,Europe/London */
    public function permalink(string $rest): string
    {
        $cities = new CityRepository();
        $tzList = (new TimezoneRepository())->all();
        try {
            $parsed = TimezoneService::parsePermalink($rest);
        } catch (InvalidArgumentException $e) {
            http_response_code(404);
            return $this->renderConvert([
                'fromIana' => 'UTC', 'toIanas' => [], 'localWall' => '',
                'result' => null, 'permalink' => '', 'timezoneList' => $tzList,
                'cityList' => $cities->featured(30),
                'warnings' => [], 'errors' => [$e->getMessage()],
            ]);
        }

        // Tokens that are city slugs instead of IANA names.
        $fromRaw = explode('@', rawurldecode(trim($rest, '/')))[1] ?? '';
        $toPart = '';
        $pos = strrpos(rawurldecode(trim($rest, '/')), '/to/');
        if ($pos !== false) {
            $toPart = substr(rawurldecode(trim($rest, '/')), $pos + 4);
        }
        $from = self::resolveToken($fromRaw, $cities) ?? $parsed['from_iana'] ?? 'UTC';
        $tos = [];
        foreach (explode(',', $toPart) as $token) {
            $iana = self::resolveToken(trim($token), $cities);
            if ($iana !== null) {
                $tos[] = $iana;
            }
        }
        if ($tos === []) {
            $tos = $parsed['to_ianas'];
        }

        $errors = $parsed['invalid'] !== []
            ? ['Unknown timezone(s): ' . implode(', ', $parsed['invalid'])] : [];
        $localWall = str_replace(' ', 'T', substr($parsed['local'], 0, 16));
        $result = null;
        if ($errors === [] && $tos !== []) {
            try {
                $result = $this->convert($localWall, $from, $tos);
            } catch (InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            }
        }

        if ($result !== null) {
            $this->logEvent(
                'INSERT INTO conversion_events (from_iana,to_ianas_json,source_ts,ip_hash,user_agent_hash) VALUES (?,?,?,?,?)',
                [$from, json_encode($tos), $result['source']['local'], $this->ipHash(),
                    hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''))]
            );
        }

        return $this->renderConvert([
            'fromIana'   => $from,
            'toIanas'    => $tos,
            'localWall'  => $localWall,
            'result'     => $result,
            'permalink'  => TimezoneService::buildPermalink($localWall, $from, $tos),
            'timezoneList' => $tzList,
            'cityList'   => $cities->featured(30),
            'warnings'   => $result['warnings'] ?? [],
            'errors'     => $errors,
        ]);
    }

    private function convert(string $localWall, string $fromIana, array $toIanas): array
    {
        return (new TimezoneService())->convertLocal($localWall, $fromIana, $toIanas);
    }

    private function renderConvert(array $data): string
    {
        return $this->view('frontend/convert', $data + [
            'title'           => 'Timezone Converter — Convert times between zones',
            'metaDescription' => 'Convert 3:00 PM IST to PST, GMT, CET and more. DST-aware, with prev/next-day labels and shareable permalinks.',
            'metaKeywords'    => 'time zone converter, ist to pst, convert time, timezone difference',
            'canonical'       => !empty($data['permalink']) ? base_url(ltrim($data['permalink'], '/')) : base_url('convert'),
            'ogType'          => 'website',
        ]);
    }
}
