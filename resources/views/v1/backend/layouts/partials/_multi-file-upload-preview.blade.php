@php
    $inputId = $inputId ?? 'file-input-' . uniqid();
    $currentFiles = isset($entity) ? $entity->cloudFiles->sortBy(fn ($file) => $file->metadata['page'] ?? 0) : collect();
@endphp

@push('styles')
<style>
    .file-gallery-wrapper { display: flex; flex-wrap: wrap; gap: 8px; }
    .file-gallery-item { position: relative; width: 120px; border: 1px solid #dee2e6; border-radius: 8px; background: #f8f9fa; overflow: hidden; }
    .file-gallery-item img { width: 100%; height: 100px; object-fit: cover; display: block; }
    .file-gallery-item .file-thumb { width: 100%; height: 100px; display: flex; align-items: center; justify-content: center; color: #adb5bd; font-size: 2rem; }
    .file-gallery-item .file-page { display: block; text-align: center; font-size: 11px; color: #6c757d; padding: 2px 0; }
    .file-gallery-empty { color: #6c757d; font-size: 0.875rem; }
</style>
@endpush

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('Plateforme cloud') }}</label>
        <select name="cloud_platform_uuid" class="form-select @error('cloud_platform_uuid') is-invalid @enderror" {{ isset($cloudPlatformRequired) && $cloudPlatformRequired ? 'required' : '' }}>
            <option value="">{{ __('Sélectionnez une plateforme cloud') }}</option>
            @foreach(getActiveCloudPlatforms() as $platform)
                @php
                    $selectedPlatform = old('cloud_platform_uuid', isset($entity) && $currentFiles->first() ? $currentFiles->first()->cloudFolder?->platform?->uuid : '');
                @endphp
                <option value="{{ $platform->uuid }}" {{ $selectedPlatform == $platform->uuid ? 'selected' : '' }}>
                    {{ $platform->label }}
                </option>
            @endforeach
        </select>
        @error('cloud_platform_uuid') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __($form_label) }}</label>
        <input type="file" name="files[]" id="{{ $inputId }}" multiple accept="application/pdf,image/jpeg,image/png,image/webp" {{ isset($fileRequired) && $fileRequired ? 'required' : '' }} class="form-control @error('files') is-invalid @enderror @error('files.*') is-invalid @enderror" />
        @error('files') <div class="invalid-feedback">{{ $message }}</div> @enderror
        @error('files.*') <div class="invalid-feedback">{{ $message }}</div> @enderror
        <small class="text-muted">{{ __($format_accept) }}</small>
        @if(isset($entity) && $currentFiles->count() > 0)
            <div class="mt-2">
                <label class="form-label small fw-medium">{{ __('Fichiers actuels (:count)', ['count' => $currentFiles->count()]) }}</label>
                <div class="file-gallery-wrapper">
                    @foreach($currentFiles as $file)
                        <div class="file-gallery-item">
                            <a href="{{ route('cloud-file.show', ['uuid' => $file->uuid]) }}" target="_blank" rel="noopener noreferrer">
                                @if (str_starts_with($file->mime_type, 'image/'))
                                    <img src="{{ route('cloud-file.show', ['uuid' => $file->uuid]) }}" alt="{{ __('Page') }} {{ $file->metadata['page'] ?? $loop->iteration }}">
                                @else
                                    <div class="file-thumb"><i class="bx bx-file"></i></div>
                                @endif
                            </a>
                            <span class="file-page">{{ __('Page') }} {{ $file->metadata['page'] ?? $loop->iteration }}</span>
                        </div>
                    @endforeach
                </div>
                <p class="file-gallery-empty mt-1">{{ __('Le retrait de fichier se fait depuis la fiche du document.') }}</p>
            </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
    (function () {
        var select = document.querySelector('select[name="cloud_platform_uuid"]');
        if (!select) return;

        var container = select.closest('.col-md-6') || select.parentElement;

        function showMessage() {
            var feedback = container.querySelector('.cloud-platform-invalid');
            if (!feedback) {
                feedback = document.createElement('div');
                feedback.className = 'cloud-platform-invalid text-danger small mt-1';
                container.appendChild(feedback);
            }
            feedback.textContent = @js(__('Veuillez sélectionner une plateforme cloud.'));
        }

        function clearMessage() {
            var feedback = container.querySelector('.cloud-platform-invalid');
            if (feedback) feedback.remove();
        }

        // Choices.js masque le <select> : la bulle native ne s'affiche pas.
        // On intercepte l'événement `invalid` pour afficher notre propre message.
        select.addEventListener('invalid', function (event) {
            event.preventDefault();
            showMessage();
        });

        select.addEventListener('change', clearMessage);
    })();
</script>
@endpush