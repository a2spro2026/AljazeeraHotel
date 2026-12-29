<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class HotelMarketing
{
    public static function path(): string
    {
        return storage_path('app/hotel_marketing.json');
    }

    public static function dir(): string
    {
        return storage_path('app/marketing');
    }

    /** @return array<string, mixed> */
    public static function load(): array
    {
        $path = self::path();
        if (! File::exists($path)) {
            return self::empty();
        }
        $data = json_decode(File::get($path), true);

        return is_array($data) ? array_merge(self::empty(), $data) : self::empty();
    }

    /** @return array<string, mixed> */
    public static function empty(): array
    {
        return [
            'library' => [],
            'campaigns' => [],
            'expenses' => [],
            'connection' => [],
        ];
    }

    /** @param  array<string, mixed>  $data */
    public static function save(array $data): void
    {
        File::ensureDirectoryExists(self::dir());
        File::put(self::path(), json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    /** @return array<string, mixed> */
    public static function overview(): array
    {
        $data = self::load();

        return [
            'library' => array_values($data['library']),
            'campaigns' => array_values($data['campaigns']),
            'expenses' => array_values($data['expenses']),
            'connection' => self::publicConnection($data['connection'] ?? []),
            'spent' => self::spentTotal($data['expenses']),
        ];
    }

    public static function storeUpload(UploadedFile $file, string $title): array
    {
        $mime = (string) $file->getMimeType();
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $videoExt = ['mp4', 'mov', 'webm', 'm4v'];
        $photoExt = ['jpg', 'jpeg', 'png', 'webp'];
        $isVideo = in_array($ext, $videoExt, true) && (str_starts_with($mime, 'video/') || $mime === 'application/octet-stream');
        $isPhoto = in_array($ext, $photoExt, true) && str_starts_with($mime, 'image/');
        if (! $isVideo && ! $isPhoto) {
            abort(422, 'Ajoutez une photo ou une vidéo.');
        }

        $id = 'Mk'.Str::lower(Str::random(10));
        $safeExt = $ext !== '' ? $ext : ($isVideo ? 'mp4' : 'jpg');
        File::ensureDirectoryExists(self::dir());
        $file->move(self::dir(), $id.'.'.$safeExt);

        $item = [
            'id' => $id,
            'title' => $title !== '' ? $title : pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'kind' => $isVideo ? 'video' : 'photo',
            'ext' => $safeExt,
            'status' => 'pret',
            'created_at' => now()->format('d/m/Y H:i'),
            'published_at' => null,
            'channels' => [],
        ];

        $data = self::load();
        array_unshift($data['library'], $item);
        self::save($data);

        return $item;
    }

    public static function filePath(string $id): ?string
    {
        $item = self::findLibrary($id);
        if (! $item) {
            return null;
        }
        $path = self::dir().DIRECTORY_SEPARATOR.$item['id'].'.'.$item['ext'];

        return File::exists($path) ? $path : null;
    }

    public static function deleteLibrary(string $id): void
    {
        $data = self::load();
        $item = self::findLibrary($id);
        abort_unless($item, 404, 'Fichier introuvable.');
        abort_if(($item['status'] ?? '') === 'publie', 422, 'Un fichier déjà publié reste dans la bibliothèque.');

        $path = self::filePath($id);
        if ($path) {
            File::delete($path);
        }
        $data['library'] = array_values(array_filter($data['library'], fn ($row) => ($row['id'] ?? '') !== $id));
        self::save($data);
    }

    /** @param  array<string, mixed>  $input */
    public static function saveCampaign(array $input): array
    {
        $media = self::findLibrary((string) ($input['media_id'] ?? ''));
        abort_unless($media, 422, 'Choisissez un fichier de la bibliothèque.');

        $channels = array_values(array_intersect((array) ($input['channels'] ?? []), ['facebook', 'instagram', 'tiktok']));
        abort_if($channels === [], 422, 'Choisissez au moins un réseau.');

        $campaign = [
            'id' => 'Cp'.Str::lower(Str::random(10)),
            'media_id' => $media['id'],
            'title' => trim((string) ($input['title'] ?? $media['title'])),
            'text' => trim((string) ($input['text'] ?? '')),
            'channels' => $channels,
            'whatsapp' => preg_replace('/\D+/', '', (string) ($input['whatsapp'] ?? '')) ?: '',
            'ads' => (bool) ($input['ads'] ?? false),
            'budget' => round((float) ($input['budget'] ?? 0), 2),
            'status' => 'brouillon',
            'note' => '',
            'created_at' => now()->format('d/m/Y H:i'),
            'published_at' => null,
        ];
        abort_if($campaign['whatsapp'] === '', 422, 'Indiquez le numéro WhatsApp.');
        abort_if($campaign['ads'] && $campaign['budget'] <= 0, 422, 'Indiquez le budget de la publicité.');

        $data = self::load();
        array_unshift($data['campaigns'], $campaign);
        self::save($data);

        return $campaign;
    }

    public static function publish(string $id): array
    {
        $data = self::load();
        $index = self::campaignIndex($data, $id);
        $campaign = $data['campaigns'][$index];
        $media = self::findLibrary((string) $campaign['media_id']);
        abort_unless($media, 422, 'Fichier introuvable.');

        $connection = $data['connection'] ?? [];
        $notes = [];
        $published = [];

        foreach ($campaign['channels'] as $channel) {
            if ($channel === 'facebook') {
                $result = self::publishFacebook($campaign, $media, $connection);
                $notes[] = $result['note'];
                if ($result['ok']) {
                    $published[] = 'facebook';
                }
            } elseif ($channel === 'instagram') {
                $notes[] = filled($connection['instagram_id'] ?? null)
                    ? 'Instagram : la publication réelle demande une adresse publique du fichier.'
                    : 'Instagram : compte non connecté.';
            } elseif ($channel === 'tiktok') {
                $notes[] = filled($connection['tiktok_token'] ?? null)
                    ? 'TikTok : la publication réelle demande une adresse publique du fichier.'
                    : 'TikTok : compte non connecté.';
            }
        }

        if ($published === []) {
            $campaign['status'] = 'attente';
            $campaign['note'] = implode(' ', $notes);
            $data['campaigns'][$index] = $campaign;
            self::save($data);
            abort(422, $campaign['note'] ?: 'Aucun réseau n’a pu publier.');
        }

        $campaign['status'] = 'publie';
        $campaign['published_at'] = now()->format('d/m/Y H:i');
        $campaign['note'] = implode(' ', $notes);
        $data['campaigns'][$index] = $campaign;

        foreach ($data['library'] as $i => $item) {
            if (($item['id'] ?? '') === $media['id']) {
                $data['library'][$i]['status'] = 'publie';
                $data['library'][$i]['published_at'] = $campaign['published_at'];
                $data['library'][$i]['channels'] = array_values(array_unique(array_merge($item['channels'] ?? [], $published)));
            }
        }

        if (! empty($campaign['ads'])) {
            $data['expenses'][] = self::expenseFromCampaign($campaign, 'prevu');
            $campaign['status'] = 'lance';
            $data['campaigns'][$index] = $campaign;
        }

        self::save($data);

        return $campaign;
    }

    /** @return array{ok:bool,message:string} */
    public static function launchAds(string $id): array
    {
        $data = self::load();
        $index = self::campaignIndex($data, $id);
        $campaign = $data['campaigns'][$index];
        abort_unless(! empty($campaign['ads']), 422, 'Cochez la publication avec Facebook Ads.');
        abort_if(((float) ($campaign['budget'] ?? 0)) <= 0, 422, 'Indiquez le budget de la publicité.');

        $exists = false;
        foreach ($data['expenses'] as $row) {
            if (($row['campaign_id'] ?? '') === $campaign['id']) {
                $exists = true;
                break;
            }
        }
        if (! $exists) {
            $data['expenses'][] = self::expenseFromCampaign($campaign, 'prevu');
        }

        $connection = $data['connection'] ?? [];
        $ready = filled($connection['ads_account_id'] ?? null) && filled($connection['ads_token'] ?? null);
        $message = $ready
            ? 'Le paiement Facebook Ads n’est pas encore branché. Aucun montant n’a été débité.'
            : 'Connectez le compte Facebook Ads avant de payer. Le lancement est noté dans Bal/Pub, sans débit.';
        $data['campaigns'][$index]['note'] = $message;
        self::save($data);

        return ['ok' => false, 'message' => $message];
    }

    public static function markPaid(string $expenseId, float $amount): array
    {
        $data = self::load();
        foreach ($data['expenses'] as $i => $row) {
            if (($row['id'] ?? '') !== $expenseId) {
                continue;
            }
            $data['expenses'][$i]['paid'] = round($amount, 2);
            $data['expenses'][$i]['status'] = 'paye';
            $data['expenses'][$i]['paid_at'] = now()->format('d/m/Y H:i');
            self::save($data);

            return $data['expenses'][$i];
        }
        abort(404, 'Dépense introuvable.');
    }

    /** @param  array<string, mixed>  $input */
    public static function saveConnection(array $input): array
    {
        $data = self::load();
        $current = $data['connection'] ?? [];
        foreach (['facebook_page_id', 'instagram_id', 'ads_account_id', 'whatsapp'] as $key) {
            if (array_key_exists($key, $input)) {
                $current[$key] = trim((string) $input[$key]);
            }
        }
        foreach (['facebook_token', 'instagram_token', 'tiktok_token', 'ads_token'] as $key) {
            $value = trim((string) ($input[$key] ?? ''));
            if ($value !== '') {
                $current[$key] = Crypt::encryptString($value);
            }
        }

        $pageId = trim((string) ($current['facebook_page_id'] ?? ''));
        $facebookToken = self::secret($current, 'facebook_token');
        if ($pageId !== '' && $facebookToken !== '') {
            $resolved = self::pageAccessToken($pageId, $facebookToken);
            abort_unless($resolved['ok'], 422, $resolved['note']);
            $current['facebook_token'] = Crypt::encryptString($resolved['token']);
        }

        $data['connection'] = $current;
        self::save($data);

        return self::publicConnection($current);
    }

    /** @return array<string, mixed>|null */
    public static function findLibrary(string $id): ?array
    {
        foreach (self::load()['library'] as $item) {
            if (($item['id'] ?? '') === $id) {
                return $item;
            }
        }

        return null;
    }

    /** @param  array<string, mixed>  $connection */
    private static function publicConnection(array $connection): array
    {
        return [
            'facebook_page_id' => (string) ($connection['facebook_page_id'] ?? ''),
            'instagram_id' => (string) ($connection['instagram_id'] ?? ''),
            'ads_account_id' => (string) ($connection['ads_account_id'] ?? ''),
            'whatsapp' => (string) ($connection['whatsapp'] ?? ''),
            'facebook_ready' => filled($connection['facebook_page_id'] ?? null) && filled($connection['facebook_token'] ?? null),
            'instagram_ready' => filled($connection['instagram_id'] ?? null) && filled($connection['instagram_token'] ?? null),
            'tiktok_ready' => filled($connection['tiktok_token'] ?? null),
            'ads_ready' => filled($connection['ads_account_id'] ?? null) && filled($connection['ads_token'] ?? null),
        ];
    }

    /** @param  array<int, array<string, mixed>>  $expenses */
    private static function spentTotal(array $expenses): float
    {
        $total = 0.0;
        foreach ($expenses as $row) {
            $total += (float) ($row['paid'] ?? 0);
        }

        return round($total, 2);
    }

    /** @param  array<string, mixed>  $data */
    private static function campaignIndex(array $data, string $id): int
    {
        foreach ($data['campaigns'] as $i => $row) {
            if (($row['id'] ?? '') === $id) {
                return $i;
            }
        }
        abort(404, 'Publication introuvable.');
    }

    /** @param  array<string, mixed>  $campaign */
    private static function expenseFromCampaign(array $campaign, string $status): array
    {
        return [
            'id' => 'Dp'.Str::lower(Str::random(10)),
            'campaign_id' => $campaign['id'],
            'title' => $campaign['title'],
            'channels' => $campaign['channels'],
            'budget' => $campaign['budget'],
            'paid' => 0,
            'status' => $status,
            'created_at' => now()->format('d/m/Y H:i'),
            'paid_at' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $campaign
     * @param  array<string, mixed>  $media
     * @param  array<string, mixed>  $connection
     * @return array{ok:bool,note:string}
     */
    private static function publishFacebook(array $campaign, array $media, array $connection): array
    {
        $pageId = trim((string) ($connection['facebook_page_id'] ?? ''));
        $token = self::secret($connection, 'facebook_token');
        if ($pageId === '' || $token === '') {
            return ['ok' => false, 'note' => 'Facebook : page non connectée.'];
        }

        $path = self::filePath((string) $media['id']);
        if (! $path) {
            return ['ok' => false, 'note' => 'Facebook : fichier introuvable.'];
        }

        $resolved = self::pageAccessToken($pageId, $token);
        if (! $resolved['ok']) {
            return ['ok' => false, 'note' => $resolved['note']];
        }
        $token = $resolved['token'];

        $caption = trim($campaign['title']."\n".$campaign['text']."\nWhatsApp : https://wa.me/".$campaign['whatsapp']);
        $isVideo = ($media['kind'] ?? '') === 'video';
        $host = $isVideo ? 'https://graph-video.facebook.com/v21.0/' : 'https://graph.facebook.com/v21.0/';
        $endpoint = $host.$pageId.($isVideo ? '/videos' : '/photos');
        $payload = [
            'access_token' => $token,
            $isVideo ? 'description' : 'caption' => $caption,
        ];
        if ($isVideo) {
            $payload['title'] = (string) ($campaign['title'] ?? '');
        }

        try {
            $response = self::facebookHttp()
                ->attach('source', File::get($path), basename($path))
                ->post($endpoint, $payload);
        } catch (\Throwable) {
            return ['ok' => false, 'note' => 'Facebook : envoi impossible.'];
        }

        if (! $response->successful()) {
            return ['ok' => false, 'note' => self::facebookRefusal($response->json())];
        }

        return ['ok' => true, 'note' => 'Facebook : publié.'];
    }

    /** @param  array<string, mixed>|null  $json */
    private static function facebookRefusal(?array $json): string
    {
        $code = (int) ($json['error']['code'] ?? 0);
        $subcode = (int) ($json['error']['error_subcode'] ?? 0);
        if ($code === 190 || $subcode === 463) {
            return 'Facebook : le jeton a expiré. Enregistrez un nouveau jeton de page.';
        }

        $message = trim((string) ($json['error']['error_user_msg'] ?? $json['error']['message'] ?? ''));
        if (str_contains($message, 'No permission to publish the video')) {
            return 'Facebook : la vidéo exige le jeton de la page, pas le jeton utilisateur.';
        }
        if ($message !== '') {
            return 'Facebook : '.$message;
        }

        return 'Facebook : la page a refusé la publication.';
    }

    /** @return array{ok:bool,token:string,note:string} */
    private static function pageAccessToken(string $pageId, string $token): array
    {
        try {
            $me = self::facebookHttp()->get('https://graph.facebook.com/v21.0/me', [
                'fields' => 'id',
                'access_token' => $token,
            ]);
        } catch (\Throwable) {
            return ['ok' => false, 'token' => '', 'note' => 'Facebook : envoi impossible.'];
        }

        if (! $me->successful()) {
            return ['ok' => false, 'token' => '', 'note' => self::facebookRefusal($me->json())];
        }

        if ((string) $me->json('id') === $pageId) {
            return ['ok' => true, 'token' => $token, 'note' => ''];
        }

        try {
            $page = self::facebookHttp()->get('https://graph.facebook.com/v21.0/'.$pageId, [
                'fields' => 'access_token',
                'access_token' => $token,
            ]);
        } catch (\Throwable) {
            return ['ok' => false, 'token' => '', 'note' => 'Facebook : envoi impossible.'];
        }

        $pageToken = trim((string) $page->json('access_token'));
        if (! $page->successful() || $pageToken === '') {
            return ['ok' => false, 'token' => '', 'note' => 'Facebook : impossible d’obtenir le jeton de la page.'];
        }

        return ['ok' => true, 'token' => $pageToken, 'note' => ''];
    }

    private static function facebookHttp(): \Illuminate\Http\Client\PendingRequest
    {
        $request = Http::timeout(120)->connectTimeout(20);
        $bundle = resource_path('certs/cacert.pem');
        if (File::exists($bundle)) {
            $request = $request->withOptions(['verify' => $bundle]);
        }

        return $request;
    }

    /** @param  array<string, mixed>  $connection */
    private static function secret(array $connection, string $key): string
    {
        $value = (string) ($connection[$key] ?? '');
        if ($value === '') {
            return '';
        }
        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            return '';
        }
    }
}
