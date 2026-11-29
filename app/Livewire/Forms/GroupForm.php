<?php

declare(strict_types=1);

namespace App\Livewire\Forms;

use App\Data\GroupData;
use App\Models\Group;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Closure;
use InvalidArgumentException;
use Livewire\Form;

final class GroupForm extends Form
{
    public string $title = '';

    public string $description = '';

    public string $eventDate = '';

    public string $minValue = '';

    public string $maxValue = '';

    public bool $ownerParticipates = true;

    public function fillFrom(Group $group, bool $ownerParticipates): void
    {
        $this->title = $group->title;
        $this->description = (string) $group->description;
        $this->eventDate = $group->event_date->toDateString();
        $this->minValue = Money::toInput($group->min_value_cents);
        $this->maxValue = Money::toInput($group->max_value_cents);
        $this->ownerParticipates = $ownerParticipates;
    }

    public function toData(): GroupData
    {
        return new GroupData(
            title: $this->title,
            description: filled($this->description) ? trim($this->description) : null,
            eventDate: CarbonImmutable::createFromFormat('Y-m-d', $this->eventDate)?->startOfDay() ?? CarbonImmutable::today(),
            minValueCents: Money::toCents($this->minValue),
            maxValueCents: Money::toCents($this->maxValue),
            ownerParticipates: $this->ownerParticipates,
        );
    }

    public function validateDetails(): void
    {
        $this->validateFields(['title', 'description', 'eventDate', 'ownerParticipates']);
    }

    public function validateValues(): void
    {
        $this->validateFields(['minValue', 'maxValue']);
    }

    /**
     * @param  list<string>  $fields
     */
    private function validateFields(array $fields): void
    {
        /** @var array<string, mixed> $rules */
        $rules = $this->getRules();

        $this->validate(array_intersect_key($rules, array_flip($fields)));
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'eventDate' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'ownerParticipates' => ['boolean'],
            'minValue' => ['required', 'string', $this->money(allowZero: true)],
            'maxValue' => ['required', 'string', $this->money(allowZero: false), $this->notBelowMinimum()],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'eventDate.after_or_equal' => __('A data do evento deve ser hoje ou uma data futura.'),
            'eventDate.date_format' => __('Informe uma data válida.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'title' => __('título'),
            'description' => __('descrição'),
            'eventDate' => __('data do evento'),
            'minValue' => __('valor mínimo'),
            'maxValue' => __('valor máximo'),
        ];
    }

    private function money(bool $allowZero): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($allowZero): void {
            $cents = $this->cents($value);

            if ($cents === null || $cents > Money::MAX_CENTS || (! $allowZero && $cents === 0)) {
                $fail(__('Informe um valor entre R$ :min e R$ 100.000,00.', ['min' => $allowZero ? '0,00' : '0,01']));
            }
        };
    }

    private function notBelowMinimum(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $min = $this->cents($this->minValue);
            $max = $this->cents($value);

            if ($min !== null && $max !== null && $max < $min) {
                $fail(__('O valor máximo deve ser maior ou igual ao mínimo.'));
            }
        };
    }

    private function cents(mixed $value): ?int
    {
        try {
            return is_string($value) ? Money::toCents($value) : null;
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
