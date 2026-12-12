<?php

namespace App\Services\QuickSearch;

use App\Actions\RunQuickSearch;
use App\Models\QuickSearch;
use App\Models\User;
use App\Services\Extension\ExtensionAllowance;
use Illuminate\Http\UploadedFile;

/**
 * Runs a Buscador search, from the web form or the browser extension: checks
 * the daily and photo allowances (a cached parse with no photo is free). The
 * extension spends its own free daily credits first ({@see ExtensionAllowance});
 * one is used only when the AI worked.
 */
class StartQuickSearch
{
    public function __construct(
        private QuickSearchQuota $quota,
        private RunQuickSearch $runner,
        private ExtensionAllowance $extension,
    ) {}

    /**
     * @throws QuickSearchRefused when the daily or photo allowance is used up
     */
    public function start(User $user, string $text, ?UploadedFile $photo = null, string $channel = 'web'): QuickSearch
    {
        $costs = $photo !== null || ! QueryParser::isCached($text);
        $free = $costs && $channel === ExtensionAllowance::KEY && $this->extension->covers($user);

        if (! $free) {
            $refused = match (true) {
                ! $this->quota->allows($user, $text) => QuickSearchRefused::dailyLimit($this->quota->dailyLimit()),
                $photo !== null && ! $this->quota->allowsPhoto($user) => QuickSearchRefused::photoLimit(),
                default => null,
            };

            if ($refused !== null) {
                throw $channel === ExtensionAllowance::KEY ? $refused->afterFreeCredits($this->extension->dailyCredits()) : $refused;
            }
        }

        $search = $this->runner->execute($user, $text, $photo);

        if ($free && ($search->charged || ($photo !== null && $search->image_attributes !== null))) {
            $search->update(['free_allowance' => ExtensionAllowance::KEY]);
        }

        activity()
            ->causedBy($user)
            ->performedOn($search)
            ->withProperties(['type' => 'info', 'channel' => $channel, 'free_allowance' => $search->free_allowance])
            ->log('hizo una búsqueda rápida');

        return $search;
    }
}
