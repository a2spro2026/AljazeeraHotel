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
            'mode' => ['nullable', 'in:now,wait'],
            'scheduled_at' => ['nullable', 'string', 'max:40'],
        ], [
            'video.required' => 'Choisissez une vidéo.',
            'video.max' => 'La vidéo dépasse 100 Mo.',
            'video.uploaded' => 'Envoi refusé : la vidéo est sans doute trop lourde.',
        ]);

        return $this->run(fn () => RestauIntro::store(
            $request->file('video'),
            $request->input('mode', 'now') === 'wait' ? 'wait' : 'now',
            $request->input('scheduled_at')
        ));
    }

    public function activate(string $id): JsonResponse
    {
        return $this->run(fn () => RestauIntro::activate($id));
    }

    public function schedule(Request $request, string $id): JsonResponse
    {
        $request->validate(['scheduled_at' => ['nullable', 'string', 'max:40']]);

        return $this->run(fn () => RestauIntro::schedule($id, $request->input('scheduled_at')));
    }

    public function remove(string $id): JsonResponse
    {
        return $this->run(fn () => RestauIntro::delete($id));
    }

    public function destroy(): JsonResponse
    {
        return response()->json(RestauIntro::reset());
    }

    private function run(callable $action): JsonResponse
    {
        try {
            return response()->json($action());
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
