import { jsonRequest } from './api';
import { buildMaterialSummary, formatEuro } from './costs';
import { clamp, distance, hitTestPlacedProduct, snapLineEnd } from './geometry';
import { createRenderer } from './renderer';
import { createNotification } from '../notifications';

export function bootDrawingEditor() {
    const root = document.querySelector('[data-editor]');

    if (!root) {
        return;
    }

    new DrawingEditor(root).boot();
}

class DrawingEditor {
    constructor(root) {
        this.root = root;
        this.canvas = document.getElementById('drawingCanvas');
        this.renderer = createRenderer(this.canvas);
        this.image = new Image();
        this.raf = null;
        this.drag = null;

        const payload = JSON.parse(document.getElementById('editor-data').textContent);

        this.state = {
            drawing: payload.drawing,
            routes: payload.routes,
            products: payload.products,
            placedProducts: payload.placedProducts,
            calibration: payload.calibration,
            calibrationDraft: null,
            selectedId: null,
            activeProductId: null,
            tool: 'select',
        };

        this.nodes = {
            toolButtons: [...document.querySelectorAll('[data-tool]')],
            productCards: [...document.querySelectorAll('[data-product-id]')],
            scaleStatus: document.getElementById('scaleStatus'),
            zoomStatus: document.getElementById('zoomStatus'),
            scaleReadout: document.getElementById('scaleReadout'),
            scaleDetail: document.getElementById('scaleDetail'),
            canvasHint: document.getElementById('canvasHint'),
            placementCount: document.getElementById('placementCount'),
            emptyProperties: document.getElementById('emptyProperties'),
            propertiesForm: document.getElementById('propertiesForm'),
            deleteSelected: document.querySelector('[data-delete-selected]'),
            saveCurrent: document.querySelector('[data-save-current]'),
            fitView: document.querySelector('[data-fit-view]'),
            calibrationModal: document.getElementById('calibrationModal'),
            calibrationForm: document.getElementById('calibrationForm'),
            closeCalibration: document.querySelector('[data-close-calibration]'),
            toastStack: document.getElementById('toastStack'),
            materialItemCount: document.getElementById('materialItemCount'),
            materialUniqueCount: document.getElementById('materialUniqueCount'),
            materialTotal: document.getElementById('materialTotal'),
            materialsEmpty: document.getElementById('materialsEmpty'),
            materialsTable: document.getElementById('materialsTable'),
            materialsRows: document.getElementById('materialsRows'),
            materialsGrandTotal: document.getElementById('materialsGrandTotal'),
        };
    }

    boot() {
        this.bindToolbar();
        this.bindProducts();
        this.bindCanvas();
        this.bindProperties();
        this.bindCalibrationModal();

        this.renderer.resize();
        window.addEventListener('resize', () => {
            this.renderer.resize();
            this.requestRender();
        });

        this.image.onload = () => {
            this.state.drawing.widthPx = this.image.naturalWidth;
            this.state.drawing.heightPx = this.image.naturalHeight;
            this.renderer.fitToImage(this.image);
            this.updateStatus();
            this.requestRender();
        };
        this.image.src = this.state.drawing.imageUrl;

        this.updateStatus();
        this.updateMaterials();
    }

    bindToolbar() {
        for (const button of this.nodes.toolButtons) {
            button.addEventListener('click', () => this.setTool(button.dataset.tool));
        }

        this.nodes.fitView?.addEventListener('click', () => {
            if (this.image.complete) {
                this.renderer.fitToImage(this.image);
                this.toast('Tekening passend in beeld.');
                this.requestRender();
            }
        });

        this.nodes.saveCurrent?.addEventListener('click', () => {
            const selected = this.selectedPlacement();

            if (!selected) {
                this.toast('Alles opgeslagen.');
                return;
            }

            this.syncSelectedFromForm();
            this.savePlacement(selected);
        });
    }

    bindProducts() {
        for (const card of this.nodes.productCards) {
            const productId = Number(card.dataset.productId);

            card.addEventListener('click', () => {
                if (!this.state.calibration) {
                    this.toast('Stel eerst de schaal in voordat je producten plaatst.', 'error');
                    this.setTool('calibrate');
                    return;
                }

                this.state.activeProductId = productId;
                this.state.tool = 'place';
                this.updateStatus();
            });

            card.addEventListener('dragstart', (event) => {
                event.dataTransfer?.setData('application/x-product-id', String(productId));
                event.dataTransfer?.setData('text/plain', String(productId));
            });
        }
    }

    bindCanvas() {
        this.canvas.addEventListener('wheel', (event) => {
            event.preventDefault();
            const point = this.renderer.eventPoint(event);
            this.renderer.zoomAt(point, event.deltaY < 0 ? 1.12 : 0.88);
            this.requestRender();
        }, { passive: false });

        this.canvas.addEventListener('pointerdown', (event) => this.onPointerDown(event));
        this.canvas.addEventListener('pointermove', (event) => this.onPointerMove(event));
        this.canvas.addEventListener('pointerup', (event) => this.onPointerUp(event));
        this.canvas.addEventListener('pointercancel', (event) => this.onPointerUp(event));

        window.addEventListener('keydown', (event) => this.onSnapModifierChange(event));
        window.addEventListener('keyup', (event) => this.onSnapModifierChange(event));

        this.canvas.addEventListener('dragover', (event) => event.preventDefault());
        this.canvas.addEventListener('drop', (event) => {
            event.preventDefault();
            const productId = Number(event.dataTransfer?.getData('application/x-product-id') || event.dataTransfer?.getData('text/plain'));
            const product = this.productById(productId);

            if (!product) {
                this.toast('Product niet gevonden.', 'error');
                return;
            }

            this.placeProduct(product, this.worldPointFromEvent(event));
        });
    }

    bindProperties() {
        this.nodes.propertiesForm.addEventListener('input', () => {
            if (this.selectedPlacement()) {
                this.syncSelectedFromForm();
                this.requestRender();
            }
        });

        this.nodes.propertiesForm.addEventListener('submit', (event) => {
            event.preventDefault();
            const selected = this.selectedPlacement();

            if (!selected) {
                return;
            }

            this.syncSelectedFromForm();
            this.savePlacement(selected);
        });

        this.nodes.deleteSelected?.addEventListener('click', () => this.deleteSelected());

        window.addEventListener('keydown', (event) => {
            if (event.key === 'Delete' && this.selectedPlacement()) {
                this.deleteSelected();
            }
        });
    }

    bindCalibrationModal() {
        this.nodes.calibrationForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const draft = this.state.calibrationDraft;

            if (!draft) {
                return;
            }

            const form = new FormData(this.nodes.calibrationForm);
            const distanceValue = Number(form.get('distance'));
            const unit = form.get('unit');
            const realDistanceCm = unit === 'm' ? distanceValue * 100 : distanceValue;

            try {
                const payload = await jsonRequest(this.state.routes.calibration, {
                    method: 'POST',
                    body: {
                        start_x: draft.startX,
                        start_y: draft.startY,
                        end_x: draft.endX,
                        end_y: draft.endY,
                        real_distance_cm: realDistanceCm,
                    },
                });

                this.state.calibration = payload.calibration;
                this.state.calibrationDraft = null;
                this.hideCalibrationModal();
                this.setTool('select');
                this.toast(payload.message);
                this.requestRender();
            } catch (error) {
                this.toast(error.message, 'error');
            }
        });

        this.nodes.closeCalibration?.addEventListener('click', () => {
            this.state.calibrationDraft = null;
            this.hideCalibrationModal();
            this.requestRender();
        });
    }

    onPointerDown(event) {
        if (!this.image.complete) {
            return;
        }

        const screenPoint = this.renderer.eventPoint(event);
        const worldPoint = this.clampToDrawing(this.renderer.screenToWorld(screenPoint));

        if (event.button === 1 || this.state.tool === 'pan') {
            this.drag = { type: 'pan', last: screenPoint };
            this.canvas.setPointerCapture(event.pointerId);
            return;
        }

        if (this.state.tool === 'calibrate') {
            this.state.calibrationDraft = {
                startX: worldPoint.x,
                startY: worldPoint.y,
                endX: worldPoint.x,
                endY: worldPoint.y,
            };
            this.drag = { type: 'calibrate', lastPoint: worldPoint };
            this.canvas.setPointerCapture(event.pointerId);
            this.requestRender();
            return;
        }

        if (this.state.tool === 'place') {
            const product = this.productById(this.state.activeProductId);

            if (product) {
                this.placeProduct(product, worldPoint);
            }

            return;
        }

        const hit = this.findHit(worldPoint);
        this.selectPlacement(hit?.id ?? null);

        if (hit) {
            this.drag = {
                type: 'move',
                id: hit.id,
                offsetX: worldPoint.x - hit.x,
                offsetY: worldPoint.y - hit.y,
            };
            this.canvas.setPointerCapture(event.pointerId);
        }
    }

    onPointerMove(event) {
        if (!this.drag) {
            return;
        }

        const screenPoint = this.renderer.eventPoint(event);

        if (this.drag.type === 'pan') {
            this.renderer.panBy(screenPoint.x - this.drag.last.x, screenPoint.y - this.drag.last.y);
            this.drag.last = screenPoint;
            this.requestRender();
            return;
        }

        const worldPoint = this.clampToDrawing(this.renderer.screenToWorld(screenPoint));

        if (this.drag.type === 'calibrate') {
            this.drag.lastPoint = worldPoint;
            const endPoint = this.calibrationEndPoint(worldPoint, event.shiftKey);
            this.state.calibrationDraft.endX = endPoint.x;
            this.state.calibrationDraft.endY = endPoint.y;
            this.requestRender();
            return;
        }

        if (this.drag.type === 'move') {
            const placement = this.placementById(this.drag.id);

            if (placement) {
                placement.x = clamp(worldPoint.x - this.drag.offsetX, 0, this.drawingWidth());
                placement.y = clamp(worldPoint.y - this.drag.offsetY, 0, this.drawingHeight());
                this.requestRender();
            }
        }
    }

    onPointerUp(event) {
        if (!this.drag) {
            return;
        }

        const currentDrag = this.drag;
        this.drag = null;

        try {
            this.canvas.releasePointerCapture(event.pointerId);
        } catch {
            // Pointer capture may already be released by the browser.
        }

        if (currentDrag.type === 'calibrate') {
            const worldPoint = this.clampToDrawing(this.renderer.screenToWorld(this.renderer.eventPoint(event)));
            const endPoint = this.calibrationEndPoint(worldPoint, event.shiftKey);
            const draft = this.state.calibrationDraft;
            draft.endX = endPoint.x;
            draft.endY = endPoint.y;
            const length = distance({ x: draft.startX, y: draft.startY }, { x: draft.endX, y: draft.endY });

            if (length < 4) {
                this.state.calibrationDraft = null;
                this.toast('De kalibratielijn is te kort.', 'error');
                this.requestRender();
                return;
            }

            this.openCalibrationModal();
            return;
        }

        if (currentDrag.type === 'move') {
            const placement = this.placementById(currentDrag.id);

            if (placement) {
                this.savePlacement(placement, false);
            }
        }
    }

    onSnapModifierChange(event) {
        if (event.key !== 'Shift' || this.drag?.type !== 'calibrate' || !this.drag.lastPoint) {
            return;
        }

        const endPoint = this.calibrationEndPoint(this.drag.lastPoint, event.type === 'keydown');
        this.state.calibrationDraft.endX = endPoint.x;
        this.state.calibrationDraft.endY = endPoint.y;
        this.requestRender();
    }

    async placeProduct(product, point) {
        if (!this.state.calibration) {
            this.toast('Stel eerst de schaal in voordat je producten plaatst.', 'error');
            return;
        }

        if (!this.isInsideDrawing(point)) {
            this.toast('Product kan alleen op de tekening worden geplaatst.', 'error');
            return;
        }

        try {
            const payload = await jsonRequest(this.state.routes.placements, {
                method: 'POST',
                body: {
                    product_id: product.id,
                    label: product.name,
                    x: point.x,
                    y: point.y,
                    width_cm: product.defaultWidthCm,
                    height_cm: product.defaultHeightCm,
                    rotation_degrees: 0,
                    note: '',
                },
            });

            this.state.placedProducts.push(payload.placedProduct);
            this.state.activeProductId = null;
            this.setTool('select');
            this.selectPlacement(payload.placedProduct.id);
            this.updateMaterials();
            this.toast(payload.message);
        } catch (error) {
            this.toast(error.message, 'error');
        }
    }

    async savePlacement(placement, showToast = true) {
        try {
            const payload = await jsonRequest(`${this.state.routes.placementsBase}/${placement.id}`, {
                method: 'PATCH',
                body: {
                    label: placement.label || placement.productName || 'Object',
                    x: placement.x,
                    y: placement.y,
                    width_cm: placement.widthCm,
                    height_cm: placement.heightCm,
                    rotation_degrees: placement.rotationDegrees ?? 0,
                    note: placement.note ?? '',
                },
            });

            this.replacePlacement(payload.placedProduct);

            if (showToast) {
                this.toast(payload.message);
            }

            this.updateMaterials();
            this.requestRender();
        } catch (error) {
            this.toast(error.message, 'error');
        }
    }

    async deleteSelected() {
        const selected = this.selectedPlacement();

        if (!selected) {
            return;
        }

        try {
            const payload = await jsonRequest(`${this.state.routes.placementsBase}/${selected.id}`, {
                method: 'DELETE',
            });

            this.state.placedProducts = this.state.placedProducts.filter((placement) => placement.id !== selected.id);
            this.selectPlacement(null);
            this.updateMaterials();
            this.toast(payload.message);
        } catch (error) {
            this.toast(error.message, 'error');
        }
    }

    setTool(tool) {
        this.state.tool = tool;

        if (tool !== 'place') {
            this.state.activeProductId = null;
        }

        this.updateStatus();
        this.requestRender();
    }

    selectPlacement(id) {
        this.state.selectedId = id;
        this.updateProperties();
        this.requestRender();
    }

    syncSelectedFromForm() {
        const selected = this.selectedPlacement();

        if (!selected) {
            return;
        }

        const form = new FormData(this.nodes.propertiesForm);
        selected.label = String(form.get('label') ?? '').trim() || selected.productName || 'Object';
        selected.widthCm = Math.max(0.1, Number(form.get('widthCm')) || selected.widthCm);
        selected.heightCm = Math.max(0.1, Number(form.get('heightCm')) || selected.heightCm);
        selected.rotationDegrees = Number(form.get('rotationDegrees')) || 0;
        selected.note = String(form.get('note') ?? '');
    }

    updateProperties() {
        const selected = this.selectedPlacement();
        const hasSelection = Boolean(selected);

        this.nodes.emptyProperties.classList.toggle('is-hidden', hasSelection);
        this.nodes.propertiesForm.classList.toggle('is-hidden', !hasSelection);

        if (!selected) {
            return;
        }

        this.nodes.propertiesForm.elements.label.value = selected.label ?? '';
        this.nodes.propertiesForm.elements.widthCm.value = selected.widthCm ?? '';
        this.nodes.propertiesForm.elements.heightCm.value = selected.heightCm ?? '';
        this.nodes.propertiesForm.elements.rotationDegrees.value = selected.rotationDegrees ?? 0;
        this.nodes.propertiesForm.elements.note.value = selected.note ?? '';
    }

    updateMaterials() {
        const summary = buildMaterialSummary(this.state.placedProducts);

        this.nodes.materialItemCount.textContent = String(summary.itemCount);
        this.nodes.materialUniqueCount.textContent = String(summary.uniqueCount);
        this.nodes.materialTotal.textContent = formatEuro(summary.totalPrice);
        this.nodes.materialsGrandTotal.textContent = formatEuro(summary.totalPrice);
        this.nodes.materialsEmpty.classList.toggle('is-hidden', summary.rows.length > 0);
        this.nodes.materialsTable.classList.toggle('is-hidden', summary.rows.length === 0);
        this.nodes.materialsRows.replaceChildren(...summary.rows.map((row) => this.materialRowElement(row)));
    }

    materialRowElement(row) {
        const element = document.createElement('div');
        element.className = 'materials-row';

        element.append(
            textCell(row.name, 'materials-row__name'),
            textCell(String(row.quantity), 'materials-row__quantity'),
            textCell(formatEuro(row.unitPrice), 'materials-row__price'),
            textCell(formatEuro(row.totalPrice), 'materials-row__total'),
        );

        return element;
    }

    updateStatus() {
        this.nodes.toolButtons.forEach((button) => {
            button.classList.toggle('is-active', button.dataset.tool === this.state.tool);
        });

        this.nodes.productCards.forEach((card) => {
            card.classList.toggle('is-selected', Number(card.dataset.productId) === this.state.activeProductId);
        });

        const calibration = this.state.calibration;
        if (calibration) {
            const pixels = Number(calibration.pixelsPerCm).toFixed(2);
            const centimeters = Number(calibration.realDistanceCm).toLocaleString('nl-NL', { maximumFractionDigits: 1 });
            this.nodes.scaleStatus.textContent = `Schaal: ${pixels} px/cm`;
            this.nodes.scaleReadout.textContent = `${pixels} px per cm`;
            this.nodes.scaleDetail.textContent = `Kalibratielijn: ${centimeters} cm`;
        } else {
            this.nodes.scaleStatus.textContent = 'Schaal: niet ingesteld';
            this.nodes.scaleReadout.textContent = 'Niet ingesteld';
            this.nodes.scaleDetail.textContent = 'Kalibreer met een bekende afstand.';
        }

        this.nodes.zoomStatus.textContent = `Zoom: ${Math.round(this.renderer.viewport.scale * 100)}%`;
        this.nodes.placementCount.textContent = `${this.state.placedProducts.length} objecten geplaatst`;

        this.updateHint();
    }

    updateHint() {
        const hint = this.nodes.canvasHint;
        let text = '';

        if (this.state.tool === 'calibrate') {
            text = 'Trek een lijn tussen twee bekende punten.';
        } else if (this.state.tool === 'place' && this.state.activeProductId) {
            text = 'Klik op de tekening om het product te plaatsen.';
        } else if (this.state.tool === 'pan') {
            text = 'Sleep de tekening om te navigeren.';
        }

        hint.textContent = text;
        hint.classList.toggle('is-hidden', !text);
        this.canvas.style.cursor = this.state.tool === 'pan' ? 'grab' : 'crosshair';
    }

    requestRender() {
        if (this.raf) {
            return;
        }

        this.raf = requestAnimationFrame(() => {
            this.raf = null;
            this.renderer.render(this.state, this.image);
            this.updateStatus();
        });
    }

    openCalibrationModal() {
        this.nodes.calibrationForm.reset();
        this.nodes.calibrationModal.classList.remove('is-hidden');
        this.nodes.calibrationForm.elements.distance.focus();
    }

    hideCalibrationModal() {
        this.nodes.calibrationModal.classList.add('is-hidden');
    }

    findHit(point) {
        for (const placement of [...this.state.placedProducts].reverse()) {
            if (hitTestPlacedProduct(placement, this.state.calibration, point)) {
                return placement;
            }
        }

        return null;
    }

    productById(id) {
        return this.state.products.find((product) => product.id === Number(id));
    }

    placementById(id) {
        return this.state.placedProducts.find((placement) => placement.id === Number(id));
    }

    selectedPlacement() {
        return this.placementById(this.state.selectedId);
    }

    replacePlacement(updated) {
        this.state.placedProducts = this.state.placedProducts.map((placement) => (
            placement.id === updated.id ? updated : placement
        ));
        this.state.selectedId = updated.id;
        this.updateProperties();
    }

    worldPointFromEvent(event) {
        return this.renderer.screenToWorld(this.renderer.eventPoint(event));
    }

    calibrationEndPoint(point, shouldSnap) {
        const draft = this.state.calibrationDraft;

        if (!draft || !shouldSnap) {
            return point;
        }

        // Holding Shift constrains calibration to 45 degree increments in image coordinates.
        return this.clampToDrawing(snapLineEnd({ x: draft.startX, y: draft.startY }, point));
    }

    clampToDrawing(point) {
        return {
            x: clamp(point.x, 0, this.drawingWidth()),
            y: clamp(point.y, 0, this.drawingHeight()),
        };
    }

    isInsideDrawing(point) {
        return point.x >= 0
            && point.y >= 0
            && point.x <= this.drawingWidth()
            && point.y <= this.drawingHeight();
    }

    drawingWidth() {
        return this.state.drawing.widthPx || this.image.naturalWidth || 1;
    }

    drawingHeight() {
        return this.state.drawing.heightPx || this.image.naturalHeight || 1;
    }

    toast(message, type = 'success') {
        createNotification(message, {
            type,
            stack: this.nodes.toastStack,
        });
    }
}

function textCell(value, className) {
    const element = document.createElement('span');
    element.className = className;
    element.textContent = value;

    return element;
}
