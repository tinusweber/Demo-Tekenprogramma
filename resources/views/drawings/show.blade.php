@extends('layouts.app')

@section('title', $drawing->name)
@section('body_class', 'editor-page')

@section('content')
    <script id="editor-data" type="application/json">@json($editorPayload)</script>

    <div class="editor-shell" data-editor>
        <header class="editor-topbar">
            <div class="editor-title">
                <a href="{{ route('drawings.index') }}" class="icon-button" title="Projecten">&larr;</a>
                <div>
                    <p class="eyebrow">Editor</p>
                    <h1>{{ $drawing->name }}</h1>
                </div>
            </div>

            <div class="tool-cluster" role="toolbar" aria-label="Editor acties">
                <button class="tool-button is-active" type="button" data-tool="select">Selecteren</button>
                <button class="tool-button" type="button" data-tool="pan">Pan</button>
                <button class="tool-button" type="button" data-tool="calibrate">Schaal instellen</button>
                <button class="tool-button" type="button" data-fit-view>Passend</button>
            </div>

            <div class="status-cluster">
                <span id="scaleStatus" class="status-pill">Schaal: niet ingesteld</span>
                <span id="zoomStatus" class="status-pill">Zoom: 100%</span>
                <button class="button button--ghost" type="button" data-save-current>Opslaan</button>
                <a href="{{ route('drawings.create') }}" class="button button--accent">Nieuwe upload</a>
            </div>
        </header>

        <aside class="editor-panel product-panel">
            <div class="panel-heading">
                <p class="eyebrow">Bibliotheek</p>
                <h2>Producten</h2>
            </div>

            <div class="product-list">
                @foreach ($products as $product)
                    <button
                        type="button"
                        class="product-card"
                        draggable="true"
                        data-product-id="{{ $product->id }}"
                    >
                        <span class="product-mark">{{ strtoupper(substr($product->name, 0, 2)) }}</span>
                        <span class="product-card__body">
                            <strong>{{ $product->name }}</strong>
                            <small>{{ $product->category }} &middot; {{ number_format($product->default_width_cm, 0, ',', '.') }} x {{ number_format($product->default_height_cm, 0, ',', '.') }} cm</small>
                            <em>&euro; {{ number_format($product->unit_price ?? 0, 2, ',', '.') }}</em>
                        </span>
                    </button>
                @endforeach
            </div>
        </aside>

        <main class="canvas-stage" aria-label="Tekening editor">
            <canvas id="drawingCanvas"></canvas>
            <div id="canvasHint" class="canvas-hint is-hidden"></div>
        </main>

        <aside class="editor-panel properties-panel">
            <div class="panel-heading">
                <p class="eyebrow">Eigenschappen</p>
                <h2>Object</h2>
            </div>

            <div id="emptyProperties" class="properties-empty">
                <strong>Geen selectie</strong>
                <span id="placementCount">0 objecten geplaatst</span>
            </div>

            <form id="propertiesForm" class="properties-form is-hidden">
                <label class="field">
                    <span>Label</span>
                    <input type="text" name="label" maxlength="160">
                </label>

                <div class="field-grid">
                    <label class="field">
                        <span>Breedte cm</span>
                        <input type="number" name="widthCm" min="0.1" step="0.1">
                    </label>
                    <label class="field">
                        <span>Hoogte cm</span>
                        <input type="number" name="heightCm" min="0.1" step="0.1">
                    </label>
                </div>

                <label class="field">
                    <span>Rotatie</span>
                    <input type="number" name="rotationDegrees" step="1">
                </label>

                <label class="field">
                    <span>Notitie</span>
                    <textarea name="note" rows="4"></textarea>
                </label>

                <div class="form-actions form-actions--split">
                    <button class="button button--accent" type="submit">Opslaan</button>
                    <button class="button button--danger" type="button" data-delete-selected>Verwijderen</button>
                </div>
            </form>

            <section class="cost-card" aria-label="Kostenoverzicht">
                <div>
                    <p class="eyebrow">Kosten</p>
                    <strong id="materialTotal">&euro; 0,00</strong>
                </div>
                <dl>
                    <div>
                        <dt>Geplaatst</dt>
                        <dd id="materialItemCount">0</dd>
                    </div>
                    <div>
                        <dt>Uniek</dt>
                        <dd id="materialUniqueCount">0</dd>
                    </div>
                </dl>
            </section>

            <section class="materials-panel" aria-label="Materialenoverzicht">
                <div class="materials-heading">
                    <div>
                        <p class="eyebrow">Materialen</p>
                        <h3>Overzicht</h3>
                    </div>
                    <strong id="materialsGrandTotal">&euro; 0,00</strong>
                </div>

                <p id="materialsEmpty" class="materials-empty">Nog geen materialen geplaatst.</p>

                <div id="materialsTable" class="materials-table is-hidden">
                    <div class="materials-row materials-row--head">
                        <span>Product</span>
                        <span>Aantal</span>
                        <span>Stuk</span>
                        <span>Totaal</span>
                    </div>
                    <div id="materialsRows"></div>
                </div>
            </section>

            <section class="scale-readout">
                <p class="eyebrow">Schaal</p>
                <strong id="scaleReadout">Niet ingesteld</strong>
                <span id="scaleDetail">Kalibreer met een bekende afstand.</span>
            </section>
        </aside>
    </div>

    <div id="calibrationModal" class="modal is-hidden" role="dialog" aria-modal="true" aria-labelledby="calibrationTitle">
        <form class="modal-panel" id="calibrationForm">
            <div>
                <p class="eyebrow">Kalibratie</p>
                <h2 id="calibrationTitle">Werkelijke afstand</h2>
            </div>
            <div class="field-grid">
                <label class="field">
                    <span>Afstand</span>
                    <input type="number" name="distance" min="0.1" step="0.1" required>
                </label>
                <label class="field">
                    <span>Eenheid</span>
                    <select name="unit">
                        <option value="cm">cm</option>
                        <option value="m">meter</option>
                    </select>
                </label>
            </div>
            <div class="form-actions form-actions--split">
                <button class="button button--accent" type="submit">Schaal opslaan</button>
                <button class="button button--ghost" type="button" data-close-calibration>Annuleren</button>
            </div>
        </form>
    </div>

    <div id="toastStack" class="toast-stack" aria-live="polite"></div>
@endsection
