<?php

namespace App\Http\Controllers;

use App\Support\HotelMarketing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class HotelMarketingController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(HotelMarketing::overview());
    }

    public function storeLibrary(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:81920'],
            'title' => ['nullable', 'string', 'max:160'],
        ], [
            'file.required' => 'Choisissez une photo ou une vidéo.',
            'file.max' => 'Le fichier dépasse 80 Mo.',
        ]);

        $item = HotelMarketing::storeUpload($request->file('file'), trim((string) $request->input('title', '')));

        return response()->json(['item' => $item] + HotelMarketing::overview());
    }

    public function file(string $id): BinaryFileResponse
    {
        $path = HotelMarketing::filePath($id);
        abort_unless($path, 404);

        return response()->file($path);
    }

    public function destroyLibrary(string $id): JsonResponse
    {
        HotelMarketing::deleteLibrary($id);

        return response()->json(HotelMarketing::overview());
    }

    public function storeCampaign(Request $request): JsonResponse
    {
        $data = $request->validate([
            'media_id' => ['required', 'string', 'max:40'],
            'title' => ['nullable', 'string', 'max:160'],
            'text' => ['nullable', 'string', 'max:2000'],
            'channels' => ['required', 'array', 'min:1'],
            'channels.*' => ['in:facebook,instagram,tiktok'],
            'whatsapp' => ['required', 'string', 'max:30'],
            'ads' => ['sometimes', 'boolean'],
            'budget' => ['nullable', 'numeric', 'min:0'],
        ], [
            'whatsapp.required' => 'Indiquez le numéro WhatsApp.',
        ]);

        $campaign = HotelMarketing::saveCampaign($data);

        return response()->json(['campaign' => $campaign] + HotelMarketing::overview());
    }

    public function publish(string $id): JsonResponse
    {
        $campaign = HotelMarketing::publish($id);

        return response()->json(['campaign' => $campaign] + HotelMarketing::overview());
    }

    public function ads(string $id): JsonResponse
    {
        $result = HotelMarketing::launchAds($id);

        return response()->json($result + HotelMarketing::overview(), $result['ok'] ? 200 : 422);
    }

    public function pay(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
        ], [
            'amount.required' => 'Indiquez le montant payé.',
        ]);

        $expense = HotelMarketing::markPaid($id, (float) $data['amount']);

        return response()->json(['expense' => $expense] + HotelMarketing::overview());
    }

    public function saveConnection(Request $request): JsonResponse
    {
        $data = $request->validate([
            'facebook_page_id' => ['nullable', 'string', 'max:80'],
            'facebook_token' => ['nullable', 'string', 'max:400'],
            'instagram_id' => ['nullable', 'string', 'max:80'],
            'instagram_token' => ['nullable', 'string', 'max:400'],
            'tiktok_token' => ['nullable', 'string', 'max:400'],
            'ads_account_id' => ['nullable', 'string', 'max:80'],
            'ads_token' => ['nullable', 'string', 'max:400'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
        ]);

        return response()->json([
            'connection' => HotelMarketing::saveConnection($data),
            'message' => 'Connexions enregistrées.',
        ] + HotelMarketing::overview());
    }
}
