@extends('layouts.app')

@section('title', 'Projectoverzicht')

@section('content')
    <main class="workspace-page">
        <header class="workspace-header">
            <div>
                <p class="eyebrow">Universeel tekenprogramma</p>
                <h1>Projectoverzicht</h1>
            </div>
            <div class="header-actions">
                <a href="{{ route('products.index') }}" class="button button--ghost">Producten</a>
                <a href="{{ route('drawings.create') }}" class="button button--accent">Nieuwe tekening</a>
            </div>
        </header>

        <section class="metric-strip" aria-label="Overzicht">
            <div>
                <span>{{ $drawings->count() }}</span>
                <p>Tekeningen</p>
            </div>
            <div>
                <span>{{ $productCount }}</span>
                <p>Producten</p>
            </div>
            <div>
                <span>{{ $drawings->whereNotNull('scaleCalibration')->count() }}</span>
                <p>Gekalibreerd</p>
            </div>
        </section>

        @if ($drawings->isEmpty())
            <section class="empty-state">
                <p class="eyebrow">Geen projecten</p>
                <h2>Upload een bouwtekening om te starten.</h2>
                <a href="{{ route('drawings.create') }}" class="button button--accent">Upload tekening</a>
            </section>
        @else
            <section class="project-grid">
                @foreach ($drawings as $drawing)
                    <a class="project-card" href="{{ route('drawings.show', $drawing) }}">
                        <div class="project-card__preview">
                            <img src="{{ $drawing->imageUrl() }}" alt="">
                        </div>
                        <div class="project-card__body">
                            <div>
                                <h2>{{ $drawing->name }}</h2>
                                <p>{{ $drawing->original_filename }}</p>
                            </div>
                            <dl>
                                <div>
                                    <dt>Schaal</dt>
                                    <dd>{{ $drawing->scaleCalibration ? number_format($drawing->scaleCalibration->pixels_per_cm, 2, ',', '.') . ' px/cm' : 'Niet ingesteld' }}</dd>
                                </div>
                                <div>
                                    <dt>Objecten</dt>
                                    <dd>{{ $drawing->placed_products_count }}</dd>
                                </div>
                            </dl>
                        </div>
                    </a>
                @endforeach
            </section>
        @endif
    </main>
@endsection
