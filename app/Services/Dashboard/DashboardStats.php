<?php

namespace App\Services\Dashboard;

use App\Enums\DashboardPersona;

/**
 * Placeholder figures for the dashboard boilerplate.
 *
 * Each persona returns the stat tiles its panel renders. Wiring real data later
 * means replacing the bodies here; the views stay untouched.
 */
class DashboardStats
{
    /**
     * @return array<int, array{label: string, value: string, hint: string, icon: string, tone: string}>
     */
    public function for(DashboardPersona $persona): array
    {
        return match ($persona) {
            DashboardPersona::Newcomer => $this->newcomer(),
            DashboardPersona::Root => $this->root(),
            DashboardPersona::Moderator => $this->moderator(),
            DashboardPersona::Family => $this->family(),
            DashboardPersona::Transit => $this->transit(),
        };
    }

    /**
     * The newcomer panel runs on real data - see {@see NewcomerPanel}.
     *
     * @return array<int, array{label: string, value: string, hint: string, icon: string, tone: string}>
     */
    protected function newcomer(): array
    {
        return [];
    }

    /**
     * The family panel runs on real data - see {@see FamilyPanel}.
     *
     * @return array<int, array{label: string, value: string, hint: string, icon: string, tone: string}>
     */
    protected function family(): array
    {
        return [];
    }

    /**
     * The transit panel runs on real data - see {@see TransitPanel}.
     *
     * @return array<int, array{label: string, value: string, hint: string, icon: string, tone: string}>
     */
    protected function transit(): array
    {
        return [];
    }

    /**
     * The moderation panel runs on real data - see {@see ModeratorPanel}.
     *
     * @return array<int, array{label: string, value: string, hint: string, icon: string, tone: string}>
     */
    protected function moderator(): array
    {
        return [];
    }

    /**
     * The root panel runs on real data - see {@see RootPanel}.
     *
     * @return array<int, array{label: string, value: string, hint: string, icon: string, tone: string}>
     */
    protected function root(): array
    {
        return [];
    }
}
