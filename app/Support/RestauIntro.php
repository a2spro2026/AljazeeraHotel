<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Vidéo d'ouverture de l'app Restau-Aljazeera, remplaçable depuis Habillage.
 * Toutes les vidéos envoyées restent dans une bibliothèque : en cours, en attente ou déjà diffusées.
 */
class RestauIntro
{
    public const DEFAULT_URL = '/videos/restau-intro.mp4';

    public const DEFAULT_ID = 'origine';

    public const DEFAULT_NAME = 'Tajine, thé à la menthe et table marocaine, avec musique';

    public const MAX_SECONDS = 20;

    /** Formats lus tels quels par les navigateurs quand ffmpeg n'est pas disponible. */
    public const PLAYABLE = ['mp4', 'm4v', 'webm', 'mov'];

    private const DIR = 'restau';

    private static function metaPath(): string
    {
        return storage_path('app/restau_intro.json');
    }

    private static function validFile(string $file): bool
    {
        return (bool) preg_match('#^'.self::DIR.'/intro-[A-Za-z0-9_-]+\.(mp4|m4v|webm|mov)$#', $file);
    }

    /** @return array{active:?string, videos:list<array<string,mixed>>} */
    private static function read(): array
    {
        $raw = @file_get_contents(self::metaPath());
        $data = is_string($raw) ? json_decode($raw, true) : null;
        if (! is_array($data)) {
            return ['active' => null, 'videos' => []];
        }

        if (! isset($data['videos']) && isset($data['file'])) {
            $file = (string) $data['file'];
            if (! self::validFile($file)) {
                return ['active' => null, 'videos' => []];
            }
            $id = pathinfo($file, PATHINFO_FILENAME);
            $at = (string) ($data['updated_at'] ?? now()->toIso8601String());

            return ['active' => $id, 'videos' => [[
                'id' => $id,
                'file' => $file,
                'name' => (string) ($data['name'] ?? ''),
                'uploaded_at' => $at,
                'started_at' => $at,
                'ended_at' => null,
                'aired' => 1,
                'scheduled_at' => null,
            ]]];
        }

        $disk = Storage::disk('public');
        $videos = [];
        foreach ((array) ($data['videos'] ?? []) as $v) {
            $file = is_array($v) ? (string) ($v['file'] ?? '') : '';
            if (self::validFile($file) && $disk->exists($file)) {
                $videos[] = $v;
            }
        }
        $active = isset($data['active']) ? (string) $data['active'] : null;
        if ($active !== null && ! in_array($active, array_column($videos, 'id'), true)) {
            $active = null;
        }

        return ['active' => $active, 'videos' => $videos];
    }

    private static function write(array $data): void
    {
        file_put_contents(
            self::metaPath(),
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
            LOCK_EX
        );
    }

    /** Passe à l'antenne la vidéo programmée dont l'heure est arrivée. */
    private static function state(): array
    {
        $data = self::read();
        $now = CarbonImmutable::now();
        $due = null;
        foreach ($data['videos'] as $v) {
            $at = $v['scheduled_at'] ?? null;
            if ($at && CarbonImmutable::parse($at)->lessThanOrEqualTo($now)
                && ($due === null || $at > $due['scheduled_at'])) {
                $due = $v;
            }
        }
        if ($due !== null) {
            $data = self::switchTo($data, $due['id'], CarbonImmutable::parse($due['scheduled_at']));
            foreach ($data['videos'] as &$v) {
                if (($v['scheduled_at'] ?? null) && CarbonImmutable::parse($v['scheduled_at'])->lessThanOrEqualTo($now)) {
                    $v['scheduled_at'] = null;
                }
            }
            unset($v);
            self::write($data);
        }

        return $data;
    }

    private static function switchTo(array $data, ?string $id, CarbonImmutable $at): array
    {
        if ($data['active'] === $id) {
            return $data;
        }
        foreach ($data['videos'] as &$v) {
            if ($v['id'] === $data['active']) {
                $v['ended_at'] = $at->toIso8601String();
            }
            if ($v['id'] === $id) {
                $v['started_at'] = $at->toIso8601String();
                $v['ended_at'] = null;
                $v['aired'] = (int) ($v['aired'] ?? 0) + 1;
                $v['scheduled_at'] = null;
            }
        }
        unset($v);
        $data['active'] = $id;

        return $data;
    }

    private static function find(array $data, string $id): array
    {
        foreach ($data['videos'] as $v) {
            if ($v['id'] === $id) {
                return $v;
            }
        }
        throw new RuntimeException('Vidéo introuvable dans la bibliothèque.');
    }

    /** @return array{file:?string, name:?string, updated_at:?string} */
    public static function meta(): array
    {
        $data = self::state();
        if ($data['active'] === null) {
            return ['file' => null, 'name' => null, 'updated_at' => null];
        }
        $v = self::find($data, $data['active']);

        return [
            'file' => (string) $v['file'],
            'name' => (string) ($v['name'] ?? ''),
            'updated_at' => (string) ($v['started_at'] ?? $v['uploaded_at'] ?? ''),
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

    /** @return array{url:string, custom:bool, name:?string, updated_at:?string, size:int, library:list<array<string,mixed>>} */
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
            'library' => self::library(),
        ];
    }

    /** @return list<array<string,mixed>> */
    public static function library(): array
    {
        $data = self::state();
        $disk = Storage::disk('public');
        $items = [];
        foreach (array_reverse($data['videos']) as $v) {
            $active = $v['id'] === $data['active'];
            $path = $disk->path($v['file']);
            $items[] = [
                'id' => $v['id'],
                'name' => (string) ($v['name'] ?? ''),
                'url' => '/storage/'.$v['file'].'?v='.self::stamp($path),
                'size' => is_file($path) ? (int) filesize($path) : 0,
                'status' => $active ? 'live' : ((int) ($v['aired'] ?? 0) > 0 ? 'aired' : 'pending'),
                'uploaded_at' => $v['uploaded_at'] ?? null,
                'started_at' => $v['started_at'] ?? null,
                'ended_at' => $active ? null : ($v['ended_at'] ?? null),
                'scheduled_at' => $v['scheduled_at'] ?? null,
                'aired' => (int) ($v['aired'] ?? 0),
                'builtin' => false,
            ];
        }
        $path = public_path(self::DEFAULT_URL);
        $items[] = [
            'id' => self::DEFAULT_ID,
            'name' => self::DEFAULT_NAME,
            'url' => self::DEFAULT_URL.'?v='.self::stamp($path),
            'size' => is_file($path) ? (int) filesize($path) : 0,
            'status' => $data['active'] === null ? 'live' : 'aired',
            'uploaded_at' => null,
            'started_at' => null,
            'ended_at' => null,
            'scheduled_at' => null,
            'aired' => 1,
            'builtin' => true,
        ];

        return $items;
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

    /**
     * @param  'now'|'wait'  $mode
     */
    public static function store(UploadedFile $file, string $mode = 'now', ?string $scheduledAt = null): array
    {
        $when = $mode === 'now' ? null : self::futureDate($scheduledAt);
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

        $id = pathinfo($target, PATHINFO_FILENAME);
        $data = self::read();
        $data['videos'][] = [
            'id' => $id,
            'file' => $target,
            'name' => $name,
            'uploaded_at' => now()->toIso8601String(),
            'started_at' => null,
            'ended_at' => null,
            'aired' => 0,
            'scheduled_at' => $when?->toIso8601String(),
        ];
        if ($mode === 'now') {
            $data = self::switchTo($data, $id, CarbonImmutable::now());
        }
        self::write($data);

        return self::info();
    }

    public static function activate(string $id): array
    {
        $data = self::read();
        if ($id !== self::DEFAULT_ID) {
            self::find($data, $id);
        }
        self::write(self::switchTo($data, $id === self::DEFAULT_ID ? null : $id, CarbonImmutable::now()));

        return self::info();
    }

    public static function schedule(string $id, ?string $at): array
    {
        $data = self::read();
        self::find($data, $id);
        if ($id === $data['active']) {
            throw new RuntimeException('Cette vidéo est déjà en cours de diffusion.');
        }
        $when = self::futureDate($at);
        foreach ($data['videos'] as &$v) {
            if ($v['id'] === $id) {
                $v['scheduled_at'] = $when?->toIso8601String();
            }
        }
        unset($v);
        self::write($data);

        return self::info();
    }

    private static function futureDate(?string $at): ?CarbonImmutable
    {
        if (! $at) {
            return null;
        }
        try {
            $when = CarbonImmutable::parse($at)->utc();
        } catch (\Throwable) {
            throw new RuntimeException('Date de programmation invalide.');
        }
        if ($when->lessThanOrEqualTo(CarbonImmutable::now())) {
            throw new RuntimeException('Choisissez une date à venir.');
        }

        return $when;
    }

    public static function delete(string $id): array
    {
        $data = self::read();
        $video = self::find($data, $id);
        if ($id === $data['active']) {
            throw new RuntimeException('Impossible de supprimer la vidéo en cours de diffusion. Diffusez-en une autre d’abord.');
        }
        $data['videos'] = array_values(array_filter($data['videos'], fn ($v) => $v['id'] !== $id));
        self::write($data);
        Storage::disk('public')->delete($video['file']);

        return self::info();
    }

    /** Remet la vidéo d'origine à l'antenne ; la vidéo personnalisée reste dans la bibliothèque. */
    public static function reset(): array
    {
        return self::activate(self::DEFAULT_ID);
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
