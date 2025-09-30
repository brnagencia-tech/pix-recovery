<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\MetaCredentialsRequest;
use App\Models\Client;
use Illuminate\Http\JsonResponse;

class ClientMetaCredentialController extends Controller
{
    public function store(MetaCredentialsRequest $request, Client $client): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== UserRole::MASTER) {
            abort(403, 'Apenas usuários master podem atualizar credenciais Meta.');
        }

        $data = $request->validated();

        $client->fill([
            'meta_phone_id' => $data['meta_phone_id'],
            'meta_access_token' => $data['meta_access_token'],
            'whatsapp_phone' => $data['whatsapp_phone'] ?? $client->whatsapp_phone,
        ]);

        if (! empty($data['config'])) {
            $client->config_json = array_merge($client->config_json ?? [], $data['config']);
        }

        $client->save();

        return response()->json([
            'client' => [
                'id' => $client->id,
                'meta_phone_id' => $client->meta_phone_id,
                'whatsapp_phone' => $client->whatsapp_phone,
            ],
        ]);
    }
}
