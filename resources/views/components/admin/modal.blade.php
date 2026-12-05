@props(['id', 'title', 'editTitle' => null, 'subtitle' => null, 'action', 'submit' => 'Save', 'width' => 'w-[720px]', 'files' => false])

<dialog id="{{ $id }}" data-form-modal data-create-title="{{ $title }}" data-edit-title="{{ $editTitle ?? $title }}" data-create-action="{{ $action }}"
    @if ($errors->any() && old('_modal') === $id) data-reopen @endif
    class="m-auto {{ $width }} max-w-[calc(100vw-2rem)] overflow-visible rounded-xl border border-border bg-content p-0 text-white backdrop:bg-black/70">
    <form method="POST" action="{{ $action }}" @if ($files) enctype="multipart/form-data" @endif class="flex max-h-[calc(100dvh-4rem)] flex-col">
        @csrf
        <input type="hidden" name="_method" value="POST" data-method>
        <input type="hidden" name="_modal" value="{{ $id }}">
        <input type="hidden" name="_record" value="{{ old('_modal') === $id ? old('_record') : '' }}" data-record-id>
        <input type="hidden" name="_action" value="{{ old('_modal') === $id ? old('_action') : '' }}" data-action-input>

        <div class="flex items-start justify-between gap-4 border-b border-border px-6 pt-6 pb-5">
            <div>
                <h2 data-modal-title class="text-xl font-bold">{{ $title }}</h2>
                @if ($subtitle)
                    <p class="mt-1 text-sm text-text-secondary">{{ $subtitle }}</p>
                @endif
            </div>
            <button type="button" data-close-dialog class="flex size-8 items-center justify-center rounded-full bg-white/8 text-text-secondary transition hover:text-white" aria-label="Close">
                <x-lucide-x class="size-4" />
            </button>
        </div>

        <div class="flex flex-col gap-4 overflow-y-auto px-6 py-6">
            @if ($errors->any() && old('_modal') === $id)
                <div class="rounded-lg border border-danger/40 bg-danger/10 px-4 py-3 text-sm text-danger" role="alert">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            {{ $slot }}
        </div>

        <div class="flex justify-end gap-3 border-t border-border px-6 py-4">
            <button type="button" data-close-dialog class="h-10 rounded-lg border border-outline px-5 text-sm font-semibold transition hover:border-white">Cancel</button>
            <button type="submit" class="flex h-10 items-center gap-2 rounded-lg bg-accent px-6 text-sm font-semibold text-black transition hover:brightness-110">
                <x-lucide-check class="size-[18px]" /> {{ $submit }}
            </button>
        </div>
    </form>
</dialog>
