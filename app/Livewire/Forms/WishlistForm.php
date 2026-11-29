<?php

declare(strict_types=1);

namespace App\Livewire\Forms;

use App\Data\WishlistItemData;
use App\Models\Participant;
use App\Models\WishlistItem;
use App\Support\Url;
use Closure;
use Livewire\Form;

final class WishlistForm extends Form
{
    /**
     * @var array<int, array{url: string, label: string}>
     */
    public array $items = [];

    public bool $ready = false;

    public function fillFrom(Participant $participant): void
    {
        $this->items = array_values($participant->wishlistItems
            ->map(fn (WishlistItem $item): array => ['url' => $item->url, 'label' => (string) $item->label])
            ->all());

        while (count($this->items) < Participant::MIN_WISHLIST_ITEMS) {
            $this->items[] = ['url' => '', 'label' => ''];
        }

        $this->ready = $participant->ready_at !== null;
    }

    public function add(): void
    {
        if (count($this->items) < Participant::MAX_WISHLIST_ITEMS) {
            $this->items[] = ['url' => '', 'label' => ''];
        }
    }

    public function remove(int $index): void
    {
        if (count($this->items) > Participant::MIN_WISHLIST_ITEMS && isset($this->items[$index])) {
            unset($this->items[$index]);
            $this->items = array_values($this->items);
        }
    }

    public function move(int $index, int $direction): void
    {
        $target = $index + $direction;

        if (isset($this->items[$index], $this->items[$target])) {
            [$this->items[$index], $this->items[$target]] = [$this->items[$target], $this->items[$index]];
        }
    }

    /**
     * @return list<WishlistItemData>
     */
    public function toData(): array
    {
        return array_values(array_map(
            fn (array $item): WishlistItemData => new WishlistItemData(trim($item['url']), filled($item['label']) ? trim($item['label']) : null),
            $this->items,
        ));
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function rules(): array
    {
        return [
            'items' => ['array', 'min:'.Participant::MIN_WISHLIST_ITEMS, 'max:'.Participant::MAX_WISHLIST_ITEMS],
            'items.*.url' => ['required', 'string', 'max:'.Url::MAX_LENGTH, $this->httpUrl(), $this->notDuplicated()],
            'items.*.label' => ['nullable', 'string', 'max:80'],
            'ready' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'items.*.url.required' => __('Informe o link do item :position.'),
            'items.*.url.max' => __('O link do item :position é longo demais.'),
            'items.*.label.max' => __('O apelido do item :position deve ter até 80 caracteres.'),
        ];
    }

    private function httpUrl(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || ! Url::isHttp(trim($value))) {
                $fail(__('O link do item :position deve começar com http:// ou https://.', ['position' => $this->position($attribute)]));
            }
        };
    }

    private function notDuplicated(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $index = $this->position($attribute) - 1;
            $normalized = is_string($value) ? rtrim(trim($value), '/') : '';

            foreach (array_slice($this->items, 0, $index) as $previous) {
                if ($normalized !== '' && rtrim(trim($previous['url']), '/') === $normalized) {
                    $fail(__('O item :position repete um link da lista.', ['position' => $index + 1]));

                    return;
                }
            }
        };
    }

    private function position(string $attribute): int
    {
        preg_match('/items\.(\d+)\./', $attribute, $matches);

        return (int) ($matches[1] ?? 0) + 1;
    }
}
