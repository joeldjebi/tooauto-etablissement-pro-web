<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

/**
 * Notifications push (FCM) vers les usagers de l'application Tooauto Usagers.
 * Les usagers et leur fcm_token sont lus dans la table `users`, partagée avec l'API usager.
 */
class PushNotificationService
{
    /** Firebase refuse plus de 500 tokens par envoi multicast. */
    private const MULTICAST_LIMIT = 500;

    private function messaging()
    {
        $credentialsPath = storage_path('app/firebase-credentials.json');

        if (!file_exists($credentialsPath)) {
            throw new \RuntimeException('Fichier de credentials Firebase introuvable : ' . $credentialsPath);
        }

        return (new Factory())->withServiceAccount($credentialsPath)->createMessaging();
    }

    /**
     * Envoie une notification à tous les usagers ayant un token FCM.
     * Ne lève jamais d'exception : les erreurs sont journalisées.
     *
     * @return array{envoyes: int, echecs: int}
     */
    public function sendToAllUsagers(string $title, string $body, array $data = []): array
    {
        $resultat = ['envoyes' => 0, 'echecs' => 0];

        try {
            $messaging = $this->messaging();
        } catch (\Throwable $e) {
            Log::error('Push usagers : initialisation Firebase impossible.', ['error' => $e->getMessage()]);

            return $resultat;
        }

        // Les valeurs de data doivent être des chaînes pour FCM.
        $data = array_map(fn ($value) => (string) $value, $data);
        $message = CloudMessage::new()
            ->withNotification(Notification::create($title, $body))
            ->withData($data);

        DB::table('users')
            ->whereNotNull('fcm_token')
            ->where('fcm_token', '<>', '')
            ->orderBy('id')
            ->select('id', 'fcm_token')
            ->chunkById(self::MULTICAST_LIMIT, function ($users) use ($messaging, $message, &$resultat) {
                $tokens = $users->pluck('fcm_token')->unique()->values()->all();

                try {
                    $report = $messaging->sendMulticast($message, $tokens);
                    $resultat['envoyes'] += $report->successes()->count();
                    $resultat['echecs'] += $report->failures()->count();
                } catch (\Throwable $e) {
                    $resultat['echecs'] += count($tokens);
                    Log::error('Push usagers : échec d\'un lot.', ['error' => $e->getMessage()]);
                }
            });

        Log::info('Push usagers envoyé.', ['title' => $title] + $resultat);

        return $resultat;
    }
}
