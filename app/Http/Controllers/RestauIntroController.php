<?php

namespace App\Http\Controllers;

use App\Support\RestauIntro;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class RestauIntroController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(RestauIntro::info() + ['convert' => RestauIntro::ffmpeg() !== null]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'video' => ['required', 'file', 'max:102400', function ($attr, $file, $fail) {
                $mime = (string) $file->getMimeType();
                $ext = strtolower((string) $file->getClientOriginalExtension());
                $videoExt = ['mp4', 'm4v', 'mov', 'webm', 'avi', 'mkv', 'wmv', 'flv', '3gp', '3g2', 'mpg', 'mpeg', 'ogv', 'ts', 'mts', 'm2ts', 'vob', 'asf'];
                if (! str_starts_with($mime, 'video/') && ! in_array($ext, $videoExt, true)) {
                    $fail('Le fichier doit être une vidéo.');
                }
            }],
        ], [
            'video.required' => 'Choisissez une vidéo.',
            'video.max' => 'La vidéo dépasse 100 Mo.',
            'video.uploaded' => 'Envoi refusé : la vidéo est sans doute trop lourde.',
        ]);

        try {
            return response()->json(RestauIntro::store($request->file('video')));
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function destroy(): JsonResponse
    {
        return response()->json(RestauIntro::reset());
    }
}
