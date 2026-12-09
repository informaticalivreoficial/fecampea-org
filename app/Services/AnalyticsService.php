<?php

namespace App\Services;

use App\Models\Configuracoes;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Spatie\Analytics\Facades\Analytics;
use Spatie\Analytics\Period;
use Throwable;

class AnalyticsService
{
    /**
     * Cache do painel. Por padrão o pacote também guarda as respostas
     * do Google, então este cache apenas evita refazer os cálculos.
     */
    private const CACHE_MINUTES = 15;

    /**
     * Monta todos os dados exibidos no painel administrativo.
     */
    public function dashboard(int $days = 180): array
    {
        $days = in_array($days, [7, 30, 90, 180, 365, 1825], true) ? $days : 180;
        $propertyId = $this->propertyId();

        if (!$propertyId) {
            return $this->emptyResult($days, null, 'Nenhuma propriedade do Google Analytics foi configurada. Defina ANALYTICS_PROPERTY_ID no .env.');
        }

        $cacheKey = 'analytics.dashboard.' . $propertyId . '.' . $days;

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $result = $this->fetchDashboard($propertyId, $days);
            Cache::put($cacheKey, $result, now()->addMinutes(self::CACHE_MINUTES));

            return $result;
        } catch (Throwable $e) {
            Log::error('Falha ao consultar o Google Analytics: ' . $e->getMessage(), [
                'property_id' => $propertyId,
                'days' => $days,
            ]);

            $result = $this->emptyResult($days, $propertyId, $this->friendlyError($e));
            Cache::put($cacheKey, $result, now()->addMinutes(5));

            return $result;
        }
    }

    private function fetchDashboard(string $propertyId, int $days): array
    {
        Analytics::setPropertyId($propertyId);

        $end = Carbon::today();
        $start = Carbon::today()->subDays($days - 1)->startOfDay();

        $period = Period::create($start, $end);
        $previousPeriod = Period::create(
            $start->copy()->subDays($days),
            $start->copy()->subDay()
        );

        $totals = $this->normalizeTotals(Analytics::get(
            $period,
            ['activeUsers', 'screenPageViews', 'sessions', 'engagementRate', 'averageSessionDuration']
        )->first());

        $previous = $this->normalizeTotals(Analytics::get(
            $previousPeriod,
            ['activeUsers', 'screenPageViews', 'sessions', 'engagementRate', 'averageSessionDuration']
        )->first());

        $daily = Analytics::fetchTotalVisitorsAndPageViews($period, 400)
            ->map(function (array $row) {
                $date = $row['date'] instanceof Carbon ? $row['date'] : Carbon::parse($row['date']);

                return [
                    'date' => $date->format('Y-m-d'),
                    'label' => $date->format('d/m'),
                    'activeUsers' => (int) ($row['activeUsers'] ?? 0),
                    'pageViews' => (int) ($row['screenPageViews'] ?? 0),
                ];
            })
            ->sortBy('date')
            ->values()
            ->all();

        $topPages = Analytics::fetchMostVisitedPages($period, 10)
            ->map(fn (array $row) => [
                'title' => $row['pageTitle'] ?: $row['fullPageUrl'],
                'url' => $row['fullPageUrl'],
                'views' => (int) ($row['screenPageViews'] ?? 0),
            ])
            ->values()
            ->all();

        $browsers = Analytics::fetchTopBrowsers($period, 6)
            ->map(fn (array $row) => [
                'label' => $row['browser'] ?: 'Não identificado',
                'value' => (int) ($row['screenPageViews'] ?? 0),
            ])
            ->values()
            ->all();

        $countries = Analytics::fetchTopCountries($period, 6)
            ->map(fn (array $row) => [
                'label' => $row['country'] ?: 'Não identificado',
                'value' => (int) ($row['screenPageViews'] ?? 0),
            ])
            ->values()
            ->all();

        $referrers = Analytics::fetchTopReferrers($period, 6)
            ->map(fn (array $row) => [
                'label' => $row['pageReferrer'] ?: 'Acesso direto',
                'value' => (int) ($row['screenPageViews'] ?? 0),
            ])
            ->values()
            ->all();

        $realtime = (int) Analytics::getRealtime(
            Period::days(1),
            ['activeUsers']
        )->sum('activeUsers');

        $lastRecordedDate = null;
        if ($totals['activeUsers'] === 0) {
            $lastRecordedDate = $this->lastRecordedDate();
        }

        return [
            'available' => true,
            'error' => null,
            'propertyId' => $propertyId,
            'period' => [
                'days' => $days,
                'start' => $start->format('d/m/Y'),
                'end' => $end->format('d/m/Y'),
                'label' => $this->periodLabel($days),
            ],
            'totals' => $totals,
            'previous' => $previous,
            'variation' => [
                'activeUsers' => $this->variation($totals['activeUsers'], $previous['activeUsers']),
                'pageViews' => $this->variation($totals['pageViews'], $previous['pageViews']),
                'sessions' => $this->variation($totals['sessions'], $previous['sessions']),
            ],
            'daily' => $daily,
            'topPages' => $topPages,
            'browsers' => $browsers,
            'countries' => $countries,
            'referrers' => $referrers,
            'realtime' => $realtime,
            'lastRecordedDate' => $lastRecordedDate,
        ];
    }

    /**
     * A propriedade principal vem do .env. O campo do painel é usado
     * como alternativa para quem prefere configurar tudo pela interface.
     */
    public function propertyId(): ?string
    {
        $propertyId = config('analytics.property_id');

        if (!empty($propertyId)) {
            return (string) $propertyId;
        }

        try {
            $config = Configuracoes::find(1);
            $propertyId = $config->analytics_view ?? null;

            // 273699343 é o ID antigo (Universal Analytics) deste projeto.
            if (!empty($propertyId) && (string) $propertyId !== '273699343') {
                return (string) $propertyId;
            }
        } catch (Throwable $e) {
            // Banco indisponível: segue sem a alternativa.
        }

        return null;
    }

    private function normalizeTotals(?array $row): array
    {
        $row = $row ?? [];

        return [
            'activeUsers' => (int) ($row['activeUsers'] ?? 0),
            'pageViews' => (int) ($row['screenPageViews'] ?? 0),
            'sessions' => (int) ($row['sessions'] ?? 0),
            'engagementRate' => (float) ($row['engagementRate'] ?? 0),
            'averageSessionDuration' => (float) ($row['averageSessionDuration'] ?? 0),
        ];
    }

    /**
     * Quando o período selecionado está vazio, ajuda a explicar se o
     * problema é falta de acessos ou se o site parou de enviar dados.
     */
    private function lastRecordedDate(): ?string
    {
        try {
            $rows = Analytics::fetchTotalVisitorsAndPageViews(
                Period::create(Carbon::parse('2020-01-01'), Carbon::today()),
                5000
            );

            $last = $rows->sortByDesc('date')->first();

            if (!$last) {
                return null;
            }

            $date = $last['date'] instanceof Carbon ? $last['date'] : Carbon::parse($last['date']);

            return $date->format('d/m/Y');
        } catch (Throwable $e) {
            return null;
        }
    }

    private function variation(int|float $current, int|float $previous): ?float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    private function periodLabel(int $days): string
    {
        return match ($days) {
            7 => 'Últimos 7 dias',
            30 => 'Últimos 30 dias',
            90 => 'Últimos 90 dias',
            365 => 'Últimos 12 meses',
            1825 => 'Histórico completo',
            default => 'Últimos 6 meses',
        };
    }

    private function emptyResult(int $days, ?string $propertyId, string $error): array
    {
        $empty = [
            'activeUsers' => 0,
            'pageViews' => 0,
            'sessions' => 0,
            'engagementRate' => 0,
            'averageSessionDuration' => 0,
        ];

        return [
            'available' => false,
            'error' => $error,
            'propertyId' => $propertyId,
            'period' => [
                'days' => $days,
                'start' => Carbon::today()->subDays($days - 1)->format('d/m/Y'),
                'end' => Carbon::today()->format('d/m/Y'),
                'label' => $this->periodLabel($days),
            ],
            'totals' => $empty,
            'previous' => $empty,
            'variation' => ['activeUsers' => null, 'pageViews' => null, 'sessions' => null],
            'daily' => [],
            'topPages' => [],
            'browsers' => [],
            'countries' => [],
            'referrers' => [],
            'realtime' => 0,
            'lastRecordedDate' => null,
        ];
    }

    private function friendlyError(Throwable $e): string
    {
        $message = $e->getMessage();

        if (str_contains($message, 'PERMISSION_DENIED') || str_contains($message, 'sufficient permissions')) {
            return 'A conta de serviço do Google Analytics não tem permissão para esta propriedade. Compartilhe a propriedade GA4 com o e-mail da conta de serviço.';
        }

        if (str_contains($message, 'has not been used') || str_contains($message, 'disabled')) {
            return 'A Google Analytics Data API não está ativada no projeto da conta de serviço. Ative a API no Google Cloud Console.';
        }

        if (str_contains($message, 'invalid_grant') || str_contains($message, 'Invalid JWT')) {
            return 'As credenciais do Google Analytics são inválidas ou expiraram. Gere uma nova chave para a conta de serviço.';
        }

        if (config('app.debug')) {
            return 'Erro ao consultar o Google Analytics: ' . $message;
        }

        return 'Não foi possível consultar o Google Analytics agora. Verifique as credenciais e tente novamente.';
    }
}
