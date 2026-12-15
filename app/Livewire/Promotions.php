<?php

namespace App\Livewire;

use App\Models\Promotion;
use Livewire\Component;
use Livewire\WithPagination;

class Promotions extends Component
{
    use WithPagination;

    public ?int $editingPromotionId = null;
    public string $name = '';
    public string $benefit = '';
    public string $promoCode = '';
    public string $startsAt = '';
    public string $endsAt = '';
    public string $terms = '';
    public bool $isActive = true;
    public bool $showForm = false;

    public function save(): void
    {
        $endDateRules = ['nullable', 'date'];
        if ($this->startsAt !== '') {
            $endDateRules[] = 'after_or_equal:startsAt';
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'benefit' => ['required', 'string', 'max:300'],
            'promoCode' => ['nullable', 'string', 'max:80'],
            'startsAt' => ['nullable', 'date'],
            'endsAt' => $endDateRules,
            'terms' => ['nullable', 'string', 'max:300'],
            'isActive' => ['required', 'boolean'],
        ]);

        Promotion::updateOrCreate(
            ['id' => $this->editingPromotionId],
            [
                'name' => $validated['name'],
                'benefit' => $validated['benefit'],
                'promo_code' => $validated['promoCode'] ?: null,
                'starts_at' => $validated['startsAt'] ?: null,
                'ends_at' => $validated['endsAt'] ?: null,
                'terms' => $validated['terms'] ?: null,
                'is_active' => $validated['isActive'],
            ],
        );

        session()->flash(
            'promotionSaved',
            $this->editingPromotionId ? 'Promoción actualizada.' : 'Promoción creada.',
        );
        $this->cancelEdit();
    }

    public function edit(int $id): void
    {
        $promotion = Promotion::findOrFail($id);
        $this->editingPromotionId = $promotion->id;
        $this->name = $promotion->name;
        $this->benefit = $promotion->benefit;
        $this->promoCode = $promotion->promo_code ?? '';
        $this->startsAt = $promotion->starts_at?->format('Y-m-d') ?? '';
        $this->endsAt = $promotion->ends_at?->format('Y-m-d') ?? '';
        $this->terms = $promotion->terms ?? '';
        $this->isActive = $promotion->is_active;
        $this->showForm = true;
    }

    public function toggleActive(int $id): void
    {
        $promotion = Promotion::findOrFail($id);
        $promotion->update(['is_active' => ! $promotion->is_active]);
    }

    public function cancelEdit(): void
    {
        $this->reset([
            'editingPromotionId',
            'name',
            'benefit',
            'promoCode',
            'startsAt',
            'endsAt',
            'terms',
        ]);
        $this->isActive = true;
        $this->showForm = false;
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.promotions', [
            'promotions' => Promotion::query()
                ->withCount('campaigns')
                ->latest()
                ->paginate(10),
        ]);
    }
}
