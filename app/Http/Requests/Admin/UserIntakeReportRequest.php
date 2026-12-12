<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserIdentity;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class UserIntakeReportRequest extends FormRequest
{
    public const string PERIOD_ALL = 'all';

    public const string PERIOD_30_DAYS = '30d';

    public function authorize(): bool
    {
        return $this->user()->can('system');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'period' => ['nullable', Rule::in([self::PERIOD_ALL, self::PERIOD_30_DAYS])],
            'identity' => ['nullable', Rule::in(array_map(fn (UserIdentity $identity): string => $identity->value, UserIdentity::businesses()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'period.in' => 'Elegí todo o últimos 30 días.',
            'identity.in' => 'Elegí un rubro de la lista.',
        ];
    }

    public function period(): string
    {
        return $this->validated('period') ?? self::PERIOD_ALL;
    }

    public function since(): ?Carbon
    {
        return $this->period() === self::PERIOD_30_DAYS ? now()->subDays(30) : null;
    }

    public function identity(): ?UserIdentity
    {
        return UserIdentity::tryFrom((string) $this->validated('identity'));
    }
}
