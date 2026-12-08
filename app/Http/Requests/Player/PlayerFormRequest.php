<?php

namespace App\Http\Requests\Player;

use App\Domain\Player\Enums\Gender;
use App\Http\Rules\EgyptianNationalId;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class PlayerFormRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'national_id' => ['nullable', 'string', new EgyptianNationalId],
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
        ];
    }

    /**
     * Documentation for Scribe (request body).
     *
     * @return array<string, array{description: string, example?: mixed}>
     */
    public function bodyParameters(): array
    {
        return [
            'name' => [
                'description' => 'Full name of the player.',
                'example' => 'Youssef Ali',
            ],
            'national_id' => [
                'description' => 'Optional 14-digit Egyptian national ID. When given, `birth_date` and `gender` are derived from it and a conflicting value is rejected (`player.national_id_mismatch`). A duplicate in the same club returns `player.national_id_taken`.',
                'example' => '30001011234567',
            ],
            'birth_date' => [
                'description' => 'Birth date as `Y-m-d`, today or earlier. Required when `national_id` is absent (`player.birth_data_required`).',
                'example' => '2000-01-01',
            ],
            'gender' => [
                'description' => '`male` or `female`. Required when `national_id` is absent (`player.birth_data_required`).',
                'example' => 'male',
            ],
            'phone' => [
                'description' => 'Phone number, 7 to 15 digits with an optional leading `+`.',
                'example' => '+201000000000',
            ],
        ];
    }

    protected function playerName(): string
    {
        return $this->string('name')->toString();
    }

    protected function nationalId(): ?string
    {
        return $this->filled('national_id') ? $this->string('national_id')->toString() : null;
    }

    protected function birthDate(): ?CarbonImmutable
    {
        if (! $this->filled('birth_date')) {
            return null;
        }

        return CarbonImmutable::createFromFormat('Y-m-d', $this->string('birth_date')->toString())->startOfDay();
    }

    protected function gender(): ?Gender
    {
        return $this->filled('gender') ? Gender::from($this->string('gender')->toString()) : null;
    }

    protected function phone(): ?string
    {
        return $this->filled('phone') ? $this->string('phone')->toString() : null;
    }
}
