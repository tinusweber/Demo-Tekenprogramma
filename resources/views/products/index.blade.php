@extends('layouts.app')

@section('title', 'Productbibliotheek')

@section('content')
    <main class="workspace-page">
        <header class="workspace-header">
            <div>
                <p class="eyebrow">Bibliotheek</p>
                <h1>Producten en materialen</h1>
            </div>
            <a href="{{ route('drawings.index') }}" class="button button--ghost">Projecten</a>
        </header>

        <section class="library-table">
            @foreach ($products as $product)
                <article class="library-row">
                    <div class="product-mark">{{ strtoupper(substr($product->name, 0, 2)) }}</div>
                    <div>
                        <h2>{{ $product->name }}</h2>
                        <p>{{ $product->description }}</p>
                    </div>
                    <span>{{ $product->category }}</span>
                    <span>{{ number_format($product->default_width_cm, 0, ',', '.') }} x {{ number_format($product->default_height_cm, 0, ',', '.') }} cm</span>
                    <span>&euro; {{ number_format($product->unit_price ?? 0, 2, ',', '.') }}</span>
                </article>
            @endforeach
        </section>
    </main>
@endsection
