<?php

namespace App\Livewire;

use App\Models\EmailMessage;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Storage;

class EmailInbox extends Component
{
    use WithPagination;

    public string $folder = 'received';
    public string $search = '';
    public ?int $selectedId = null;

    public function mount(): void
    {
        $folder = (string) request()->query('folder', '');
        if (in_array($folder, ['sent', 'received'], true)) {
            $this->folder = $folder;
        }

        $this->search = mb_substr(trim((string) request()->query('search', '')), 0, 255);
    }

    public function setFolder(string $folder): void
    {
        if (! in_array($folder, ['sent', 'received'], true)) {
            return;
        }

        $this->folder = $folder;
        $this->selectedId = null;
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->selectedId = null;
        $this->resetPage();
    }

    public function selectMessage(int $id): void
    {
        $this->selectedId = $id;
    }

    public function closeMessage(): void
    {
        $this->selectedId = null;
    }

    public function deleteMessage(): void
    {
        abort_unless($this->selectedId, 404);

        $message = EmailMessage::query()->findOrFail($this->selectedId);
        $paths = collect($message->attachments ?? [])
            ->pluck('path')
            ->filter(fn ($path): bool => is_string($path)
                && str_starts_with($path, 'email-attachments/')
                && Storage::disk('local')->exists($path))
            ->all();

        if ($paths !== [] && ! Storage::disk('local')->delete($paths)) {
            throw new \RuntimeException('No se pudieron eliminar los archivos adjuntos del correo.');
        }

        $message->delete();
        $this->closeMessage();
        $this->resetPage();
    }

    public function render()
    {
        $messages = EmailMessage::query()
            ->where('direction', $this->folder === 'received' ? 'received' : 'sent')
            ->when(trim($this->search) !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($query) use ($term): void {
                    $query->where('subject', 'like', $term)
                        ->orWhere('sender', 'like', $term)
                        ->orWhere('recipient', 'like', $term)
                        ->orWhere('body', 'like', $term);
                });
            })
            ->latest('created_at')
            ->paginate(15);

        $selected = $this->selectedId
            ? EmailMessage::query()->find($this->selectedId)
            : null;

        $sentCount = EmailMessage::query()->where('direction', 'sent')->count();
        $receivedCount = EmailMessage::query()->where('direction', 'received')->count();

        return view('livewire.email-inbox', [
            'messages' => $messages,
            'selected' => $selected,
            'sentCount' => $sentCount,
            'receivedCount' => $receivedCount,
        ]);
    }
}
