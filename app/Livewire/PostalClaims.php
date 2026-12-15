<?php

namespace App\Livewire;

use App\Models\PostalClaim;
use App\Models\PostalPackage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class PostalClaims extends Component
{
    use WithPagination;

    #[Locked]
    public string $mode = 'table';
    public string $search = '', $statusFilter = '', $categoryFilter = '';
    public bool $modalOpen = false;
    public ?int $editingId = null;
    public string $customer_name = '', $customer_phone = '', $customer_email = '', $scope = '', $tracking_number = '';
    public string $category = 'delay', $priority = 'normal', $status = 'open', $description = '', $resolution = '';

    public function mount(string $mode = 'table'): void
    {
        $this->mode = 'table';
    }

    protected function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'scope' => ['nullable', Rule::in(['nacional', 'internacional'])],
            'tracking_number' => ['nullable', Rule::requiredIf(fn (): bool => $this->scope === 'nacional'), 'string', 'max:50'],
            'category' => ['required', Rule::in(['delay', 'damage', 'loss', 'missing', 'wrong_delivery', 'other'])],
            'priority' => ['required', Rule::in(['low', 'normal', 'high', 'urgent'])],
            'status' => ['required', Rule::in(['open', 'in_progress', 'resolved', 'closed'])],
            'description' => ['required', 'string', 'max:5000'],
            'resolution' => [Rule::requiredIf(fn (): bool => in_array($this->status, ['resolved', 'closed'], true)), 'nullable', 'string', 'max:5000'],
        ];
    }

    public function updated($property): void
    {
        if (in_array($property, ['search', 'statusFilter', 'categoryFilter'], true)) $this->resetPage();
    }

    public function edit(int $id): void
    {
        $claim = PostalClaim::findOrFail($id);
        $this->editingId = $claim->id;
        foreach (['customer_name', 'customer_phone', 'customer_email', 'scope', 'tracking_number', 'category', 'priority', 'status', 'description', 'resolution'] as $field) $this->{$field} = (string) ($claim->{$field} ?? '');
        $this->resetValidation();
        $this->modalOpen = true;
    }

    public function save(): void
    {
        $this->tracking_number = strtoupper(trim($this->tracking_number));
        $data = $this->validate();
        $packageId = null;
        $packageScope = null;
        if ($this->tracking_number !== '') {
            $package = PostalPackage::whereRaw('UPPER(tracking_number) = ?', [$this->tracking_number])->first(['id', 'scope']);
            if ($package === null) {
                $this->addError('tracking_number', 'No existe un paquete registrado con esa guía. Verifica el número o deja el campo vacío.');
                return;
            }
            $packageId = $package->id;
            $packageScope = $package->scope;
            if ($this->scope !== '' && $packageScope !== null && $this->scope !== $packageScope) {
                $this->addError('scope', 'El tipo de envío no coincide con la guía seleccionada.');
                return;
            }
        }

        $data['scope'] = $this->scope !== '' ? $this->scope : $packageScope;
        $data['tracking_number'] = $this->tracking_number !== '' ? $this->tracking_number : null;
        $data['postal_package_id'] = $packageId;
        $data['resolved_at'] = in_array($this->status, ['resolved', 'closed'], true) ? now() : null;
        $data['resolution'] = trim((string) ($data['resolution'] ?? '')) ?: null;
        DB::transaction(function () use ($data): void {
            if ($this->editingId) { PostalClaim::findOrFail($this->editingId)->update($data); return; }
            $data['assigned_to'] = Auth::id();
            $data['claim_number'] = $this->nextClaimNumber();
            PostalClaim::create($data);
        });
        $this->modalOpen = false;
        $this->resetForm();
        session()->flash('claimNotice', 'Reclamo guardado correctamente.');
    }

    private function nextClaimNumber(): string
    {
        do { $number = 'REC-'.now()->format('Ym').'-'.str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT); }
        while (PostalClaim::where('claim_number', $number)->exists());
        return $number;
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'customer_name', 'customer_phone', 'customer_email', 'scope', 'tracking_number', 'description', 'resolution']);
        $this->category = 'delay'; $this->priority = 'normal'; $this->status = 'open'; $this->resetValidation();
    }

    public function render()
    {
        $claims = PostalClaim::query()
            ->when($this->search, fn ($query) => $query->where(fn ($search) => $search->whereLike('claim_number', '%'.$this->search.'%')->orWhereLike('customer_name', '%'.$this->search.'%')->orWhereLike('tracking_number', '%'.$this->search.'%')))
            ->when($this->statusFilter, fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->categoryFilter, fn ($query) => $query->where('category', $this->categoryFilter))
            ->latest()->paginate(12);
        return view('livewire.postal-claims', compact('claims'));
    }
}
