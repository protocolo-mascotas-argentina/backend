<?php

namespace App\Services\Mail;

use Illuminate\Support\Str;

class WebmailInbox
{
    /**
     * The webmail inbox for an address, when its domain is a known provider,
     * so the verify page can offer an "Abrir Gmail" style shortcut. The
     * search term fills providers whose URL can search (Gmail searches every
     * folder, spam included).
     *
     * @return array{label: string, url: string}|null
     */
    public function for(string $email, string $search): ?array
    {
        $domain = Str::lower(Str::after($email, '@'));

        foreach (config('mail.webmail_inboxes', []) as $provider) {
            if (in_array($domain, $provider['domains'], true)) {
                return [
                    'label' => $provider['label'],
                    'url' => str_replace(':search', rawurlencode($search), $provider['url']),
                ];
            }
        }

        return null;
    }
}
