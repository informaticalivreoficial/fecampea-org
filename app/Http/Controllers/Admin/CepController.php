<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class CepController extends Controller
{
    /**
     * Consulta o CEP no ViaCEP e devolve o endereço já normalizado.
     * O resultado fica em cache por 30 dias para evitar chamadas repetidas.
     */
    public function show(string $cep)
    {
        $cep = preg_replace('/\D/', '', $cep);

        if (strlen($cep) !== 8) {
            return response()->json([
                'error' => 'Informe um CEP com 8 dígitos.',
            ], 422);
        }

        $cacheKey = 'viacep.' . $cep;

        $endereco = Cache::get($cacheKey);

        if (!is_array($endereco)) {
            try {
                $response = Http::timeout(6)
                    ->acceptJson()
                    ->get("https://viacep.com.br/ws/{$cep}/json/");

                if (!$response->successful()) {
                    return response()->json([
                        'error' => 'Não foi possível consultar o CEP agora. Tente novamente.',
                    ], 502);
                }

                $data = $response->json();

                if (!empty($data['erro'])) {
                    return response()->json([
                        'error' => 'CEP não encontrado.',
                    ], 404);
                }

                $endereco = [
                    'cep' => $data['cep'] ?? $cep,
                    'rua' => $data['logradouro'] ?? '',
                    'complemento' => $data['complemento'] ?? '',
                    'bairro' => $data['bairro'] ?? '',
                    'cidade' => $data['localidade'] ?? '',
                    'uf' => strtoupper($data['uf'] ?? ''),
                ];

                Cache::put($cacheKey, $endereco, now()->addDays(30));
            } catch (Throwable $e) {
                Log::warning('Falha ao consultar o ViaCEP: ' . $e->getMessage(), [
                    'cep' => $cep,
                ]);

                return response()->json([
                    'error' => 'Não foi possível consultar o CEP agora. Tente novamente.',
                ], 502);
            }
        }

        return response()->json($endereco);
    }
}
