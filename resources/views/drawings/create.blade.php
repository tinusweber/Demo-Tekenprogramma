@extends('layouts.app')

@section('title', 'Nieuwe tekening uploaden')

@section('content')
    <main class="workspace-page workspace-page--narrow">
        <header class="workspace-header">
            <div>
                <p class="eyebrow">Nieuw project</p>
                <h1>Nieuwe tekening uploaden</h1>
            </div>
            <a href="{{ route('drawings.index') }}" class="button button--ghost">Terug</a>
        </header>

        <form class="upload-panel" action="{{ route('drawings.store') }}" method="post" enctype="multipart/form-data">
            @csrf

            <label class="field">
                <span>Projectnaam</span>
                <input type="text" name="name" value="{{ old('name') }}" required maxlength="160" placeholder="Bijv. Kantoor begane grond">
            </label>

            <label class="field">
                <span>Omschrijving</span>
                <textarea name="description" rows="4" placeholder="Optioneel">{{ old('description') }}</textarea>
            </label>

            <label class="drop-zone">
                <input type="file" name="drawing" accept="image/png,image/jpeg" required>
                <span class="drop-zone__title">PNG, JPG of JPEG</span>
                <span class="drop-zone__meta">Maximaal 20 MB</span>
            </label>

            <div class="form-actions">
                <button class="button button--accent" type="submit">Uploaden</button>
            </div>
        </form>
    </main>
@endsection
