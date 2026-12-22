<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Vidéo d'ouverture de l'app Restau-Aljazeera, remplaçable depuis Habillage.
 */
class RestauIntro
{
    public const DEFAULT_URL = '/videos/restau-intro.mp4';

    public const MAX_SECONDS = 20;

    /** Formats lus tels quels par les navigateurs quand ffmpeg n'est pas disponible. */
    public const PLAYABLE = ['mp4', 'm4v', 'webm', 'mov'];

    private const DIR = 'restau';

    private static function metaPath(): string
    {
        return storage_path('app/restau_intro.json');
    }

    /** @return array{file:?string, name:?string, updated_at:?string} */
    public static function meta(): array
    {
        $raw = @file_get_contents(self::metaPath());
        $data = is_string($raw) ? json_decode($raw, true) : null;
        $file = is_array($data) ? (string) ($data['file'] ?? '') : '';
        if ($file === '' || ! preg_match('#^'.self::DIR.'/intro-[A-Za-z0-9_-]+\.(mp4|m4v|webm|mov)$#', $file)
            || ! Storage::disk('public')->exists($file)) {
            return ['file' => null, 'name' => null, 'updated_at' => null];
        }

        return [
            'file' => $file,
            'name' => (string) ($data['name'] ?? ''),
            'updated_at' => (string) ($data['updated_at'] ?? ''),
        ];
    }

    public static function url(): string
    {
        $meta = self::meta();
        if ($meta['file'] === null) {
            return self::DEFAULT_URL.'?v='.self::stamp(public_path(self::DEFAULT_URL));
        }

        return '/storage/'.$meta['file'].'?v='.self::stamp(Storage::disk('public')->path($meta['file']));
    }

    /** @return array{url:string, custom:bool, name:?string, updated_at:?string, size:int} */
    public static function info(): array
    {
        $meta = self::meta();
        $path = $meta['file'] ? Storage::disk('public')->path($meta['file']) : public_path(self::DEFAULT_URL);

        return [
            'url' => self::url(),
            'custom' => $meta['file'] !== null,
            'name' => $meta['name'],
            'updated_at' => $meta['updated_at'],
            'size' => is_file($path) ? (int) filesize($path) : 0,
        ];
    }

    public static function ffmpeg(): ?string
    {
        $bin = (string) config('services.ffmpeg.bin', 'ffmpeg');
        try {
            $p = new Process([$bin, '-version']);
            $p->setTimeout(10);
            $p->run();

            return $p->isSuccessful() ? $bin : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function store(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: '');
        $name = mb_substr($file->getClientOriginalName(), 0, 120);
        $disk = Storage::disk('public');
        $disk->makeDirectory(self::DIR);
        $target = self::DIR.'/intro-'.date('Ymd-His').'-'.bin2hex(random_bytes(3));

        $bin = self::ffmpeg();
        if ($bin !== null) {
            $target .= '.mp4';
            self::convert($bin, $file->getRealPath(), $disk->path($target));
        } else {
            if (! in_array($ext, self::PLAYABLE, true)) {
                throw new RuntimeException('Ce format ne peut pas être converti sur ce serveur. Envoyez la vidéo en MP4, WEBM ou MOV.');
            }
            $target .= '.'.$ext;
            $disk->putFileAs(dirname($target), $file, basename($target));
        }

        $old = self::meta()['file'];
        file_put_contents(self::metaPath(), json_encode([
            'file' => $target,
            'name' => $name,
            'updated_at' => now()->toIso8601String(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        if ($old && $old !== $target) {
            $disk->delete($old);
        }

        return self::info();
    }

    public static function reset(): array
    {
        $old = self::meta()['file'];
        @unlink(self::metaPath());
        if ($old) {
            Storage::disk('public')->delete($old);
        }

        return self::info();
    }

    private static function convert(string $bin, string $source, string $dest): void
    {
        @set_time_limit(300);
        $p = new Process([
            $bin, '-y', '-v', 'error', '-i', $source,
            '-t', (string) self::MAX_SECONDS,
            '-map', '0:v:0', '-map', '0:a:0?',
            '-vf', "scale='min(720,iw)':-2,fps=30",
            '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '27', '-pix_fmt', 'yuv420p',
            '-c:a', 'aac', '-b:a', '96k',
            '-movflags', '+faststart',
            $dest,
        ]);
        $p->setTimeout(240);
        $p->run();
        if (! $p->isSuccessful() || ! is_file($dest) || filesize($dest) < 1024) {
            @unlink($dest);
            throw new RuntimeException('La vidéo n’a pas pu être lue. Vérifiez le fichier ou essayez un autre format.');
        }
    }

    private static function stamp(string $path): string
    {
        return is_file($path) ? (string) filemtime($path) : '1';
    }
}
