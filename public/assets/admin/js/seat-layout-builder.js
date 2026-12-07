document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-layout-form]');
    if (!form) {
        return;
    }

    const totalDecks = Number(form.dataset.totalDecks ?? 1);
    const busType = form.dataset.busType ?? 'seater';
    const defaultRows = Number(form.dataset.rows ?? 10);
    const defaultColumns = Number(form.dataset.columns ?? 4);
    const grid = form.querySelector('[data-layout-grid]');
    const floorPlan = form.querySelector('[data-bus-floor-plan]');
    const driverBay = form.querySelector('[data-driver-bay]');
    const toiletBay = form.querySelector('[data-toilet-bay]');
    const nameInput = form.querySelector('[data-layout-name]');
    const modeInput = form.querySelector('[data-layout-mode]');
    const rowsInput = form.querySelector('[data-layout-rows]');
    const columnsInput = form.querySelector('[data-layout-columns]');
    const payloadInput = form.querySelector('[data-layout-payload]');
    const selectionLabel = form.querySelector('[data-selection-label]');
    const propertiesEmpty = form.querySelector('[data-properties-empty]');
    const propertiesFields = form.querySelector('[data-properties-fields]');
    const positionLabel = form.querySelector('[data-item-position]');
    let activeDeck = 1;
    let selectedItemId = null;
    let selectedPaletteType = null;
    let draggedItemId = null;
    let draggedPaletteType = null;
    let layouts = [];

    try {
        layouts = JSON.parse(form.dataset.layoutState ?? '[]');
    } catch {
        layouts = [];
    }

    const makeLayout = (deckNumber) => {
        const existing = layouts.find((layout) => Number(layout.deck_number) === deckNumber);
        const defaultMode = busType === 'sleeper' ? 'sleeper' : (busType === 'seater_sleeper' ? 'mixed' : 'seater');
        const layout = existing ? {
            deck_number: deckNumber,
            layout_name: existing.layout_name ?? `Deck ${deckNumber}`,
            mode: existing.mode ?? defaultMode,
            rows: Number(existing.rows ?? defaultRows),
            columns: Number(existing.columns ?? defaultColumns),
            items: Array.isArray(existing.items) ? existing.items : [],
        } : {
            deck_number: deckNumber,
            layout_name: deckNumber === 1 ? 'Lower deck' : 'Upper deck',
            mode: defaultMode,
            rows: defaultRows,
            columns: defaultColumns,
            items: [],
        };

        if (deckNumber === 1 && !layout.items.some((item) => item.type === 'driver')) {
            layout.items.unshift({
                id: globalThis.crypto?.randomUUID?.() ?? `driver-${Date.now()}`,
                type: 'driver',
                seat_number: null,
                deck_number: 1,
                row: 1,
                column: layout.columns,
                x: 5,
                y: 95,
                rotation: 0,
                gender_restriction: 'any',
                pricing_category: '',
                status: 'available',
                price: null,
                label: 'Driver',
            });
        }

        if (deckNumber === 1 && !existing && !layout.items.some((item) => item.type === 'toilet')) {
            layout.items.push({
                id: globalThis.crypto?.randomUUID?.() ?? `toilet-${Date.now()}`,
                type: 'toilet',
                seat_number: null,
                deck_number: 1,
                row: 1,
                column: layout.columns,
                x: Math.round(((1 - 0.5) / layout.rows) * 10000) / 100,
                y: Math.round(((layout.columns - 0.5) / layout.columns) * 10000) / 100,
                side: 'front',
                side_position: null,
                rotation: 0,
                gender_restriction: 'any',
                pricing_category: '',
                status: 'available',
                price: null,
                label: 'Toilet',
            });
        }

        return layout;
    };

    layouts = Array.from({ length: totalDecks }, (_, index) => makeLayout(index + 1));
    const currentLayout = () => layouts.find((layout) => layout.deck_number === activeDeck);
    const isSeatType = (type) => ['regular_seat', 'sleeper_berth', 'semi_sleeper', 'ladies_seat', 'blocked_seat'].includes(type);
    const seatLabel = (type) => ({
        regular_seat: 'Seat',
        sleeper_berth: 'Berth',
        semi_sleeper: 'Semi',
        ladies_seat: 'Ladies',
        blocked_seat: 'Blocked',
        driver: 'Driver',
        conductor: 'Conductor',
        aisle: 'Aisle',
        stair: 'Stairs',
        emergency_exit: 'Exit',
        toilet: 'Toilet',
        pantry: 'Pantry',
        space: 'Space',
    })[type] ?? type;

    const defaultExitSide = (row, column, layout) => {
        if (column === layout.columns && layout.columns > 1) {
            return 'right';
        }
        if (column === 1) {
            return 'left';
        }
        if (row === 1) {
            return 'front';
        }
        if (row === layout.rows && layout.rows > 1) {
            return 'rear';
        }
        return column > layout.columns / 2 ? 'right' : 'left';
    };

    const nonOverlappingExitPosition = (layout, side, targetPosition, ignoreId = null) => {
        const clamped = Math.max(8, Math.min(92, Number(targetPosition ?? 50)));
        const existingPositions = layout.items
            .filter((item) => item.type === 'emergency_exit' && (item.side ?? 'left') === side && item.id !== ignoreId)
            .map((item) => Number(item.side_position ?? item.x ?? 50));

        const hasCollision = (pos) => existingPositions.some((existingPos) => Math.abs(existingPos - pos) < 8);
        if (!hasCollision(clamped)) {
            return Math.round(clamped * 100) / 100;
        }

        for (const offset of [14, -14, 28, -28, 42, -42, 56, -56]) {
            const candidate = Math.max(8, Math.min(92, clamped + offset));
            if (!hasCollision(candidate)) {
                return Math.round(candidate * 100) / 100;
            }
        }

        return Math.round(clamped * 100) / 100;
    };

    const createItem = (type, row, column, exitOptions = null) => {
        const layout = currentLayout();
        const seatCount = layouts.reduce((count, deck) => count + deck.items.filter((item) => isSeatType(item.type)).length, 0);
        const prefix = activeDeck === 1 ? 'L' : 'U';
        const position = itemPosition(row, column, layout);
        const isDriver = type === 'driver';
        const isExit = type === 'emergency_exit';
        const isFrontToilet = type === 'toilet' && exitOptions?.side === 'front';
        const exitSide = isExit
            ? (exitOptions?.side ?? defaultExitSide(row, column, layout))
            : (isFrontToilet ? 'front' : null);
        const rawSidePosition = isExit
            ? (exitOptions?.side_position ?? (['left', 'right'].includes(exitSide) ? position.x : position.y))
            : null;
        const exitPosition = isExit ? nonOverlappingExitPosition(layout, exitSide, rawSidePosition) : null;

        return {
            id: globalThis.crypto?.randomUUID?.() ?? `item-${Date.now()}-${Math.random().toString(36).slice(2, 9)}`,
            type,
            seat_number: isSeatType(type) ? `${prefix}${seatCount + 1}` : null,
            deck_number: activeDeck,
            row: isDriver || isFrontToilet ? 1 : row,
            column: isDriver ? 1 : (isFrontToilet ? layout.columns : column),
            x: isDriver ? 5 : position.x,
            y: isDriver ? 50 : position.y,
            side: exitSide,
            side_position: exitPosition,
            rotation: 0,
            gender_restriction: type === 'ladies_seat' ? 'women' : 'any',
            pricing_category: '',
            status: type === 'blocked_seat' ? 'blocked' : 'available',
            price: null,
            label: isSeatType(type) ? '' : seatLabel(type),
        };
    };

    const updateCapacity = () => {
        const seats = layouts.reduce((count, layout) => count + layout.items.filter((item) => ['regular_seat', 'semi_sleeper', 'ladies_seat'].includes(item.type)).length, 0);
        const berths = layouts.reduce((count, layout) => count + layout.items.filter((item) => item.type === 'sleeper_berth').length, 0);
        const seatCount = document.querySelector('[data-seat-count]');
        const berthCount = document.querySelector('[data-berth-count]');
        if (seatCount) {
            seatCount.textContent = String(seats);
        }
        if (berthCount) {
            berthCount.textContent = String(berths);
        }
    };

    const renderProperties = () => {
        const item = currentLayout().items.find((layoutItem) => layoutItem.id === selectedItemId);
        if (!item || !propertiesFields || !propertiesEmpty) {
            propertiesFields?.setAttribute('hidden', '');
            propertiesEmpty?.removeAttribute('hidden');
            if (selectionLabel) {
                selectionLabel.textContent = 'Select a grid item to edit its details.';
            }
            return;
        }

        propertiesEmpty.setAttribute('hidden', '');
        propertiesFields.removeAttribute('hidden');
        if (selectionLabel) {
            selectionLabel.textContent = seatLabel(item.type);
        }
        propertiesFields.querySelector('[data-seat-number-field]').hidden = !isSeatType(item.type);
        propertiesFields.querySelector('[data-label-field]').hidden = isSeatType(item.type);
        propertiesFields.querySelector('[data-property="seat_number"]').value = item.seat_number ?? '';
        propertiesFields.querySelector('[data-property="gender_restriction"]').value = item.gender_restriction ?? 'any';
        propertiesFields.querySelector('[data-property="pricing_category"]').value = item.pricing_category ?? '';
        propertiesFields.querySelector('[data-property="price"]').value = item.price ?? '';
        propertiesFields.querySelector('[data-property="status"]').value = item.status ?? 'available';
        propertiesFields.querySelector('[data-property="label"]').value = item.label ?? '';
        propertiesFields.querySelector('[data-property="rotation"]').value = String(item.rotation ?? 0);
        propertiesFields.querySelector('[data-exit-fields]').hidden = item.type !== 'emergency_exit';
        propertiesFields.querySelector('[data-property="side"]').value = item.side ?? 'left';
        const sidePositionInput = propertiesFields.querySelector('[data-property="side_position"]');
        if (sidePositionInput) {
            sidePositionInput.value = String(Math.round(item.side_position ?? item.x ?? 50));
        }
        if (positionLabel) {
            positionLabel.textContent = item.type === 'emergency_exit'
                ? `${item.side ?? 'left'} edge · ${Math.round(item.side_position ?? item.x ?? 50)}% along edge`
                : (item.type === 'toilet' && item.side === 'front'
                    ? `Deck ${item.deck_number} · Behind driver seat (outside seat box)`
                    : `Deck ${item.deck_number} · Row ${item.row} · Column ${item.column}`);
        }
    };

    const deckTitle = form.querySelector('[data-deck-title]');
    const steeringWheelSvg = '<svg viewBox="0 0 28 28" class="bus-steering-svg" aria-hidden="true"><circle cx="14" cy="14" r="10.5" fill="none" stroke="currentColor" stroke-width="2.2"/><circle cx="14" cy="14" r="2.8" fill="none" stroke="currentColor" stroke-width="2"/><path d="M4.2 12.2h7.1M16.7 12.2h7.1M14 16.8v7.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>';
    const blockedCrossSvg = '<svg viewBox="0 0 20 20" class="bus-blocked-svg" aria-hidden="true"><circle cx="10" cy="6.2" r="2.2" fill="none" stroke="currentColor" stroke-width="1.3"/><path d="M6.2 14.2a3.8 3.8 0 0 1 7.6 0" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/><path d="M5 5l10 10M15 5L5 15" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>';
    const seatIconSvg = (isBlocked) => isBlocked
        ? `<svg viewBox="0 0 32 30" class="bus-seat-svg" aria-hidden="true"><rect x="4.5" y="2.5" width="23" height="19.5" rx="4" class="seat-cushion-blocked"/><path d="M2.5 9.5v11.5a5 5 0 0 0 5 5h17a5 5 0 0 0 5-5V9.5" class="seat-frame-blocked"/><circle cx="16" cy="9.5" r="2.1" class="seat-blocked-mark"/><path d="M12.2 16.5a3.8 3.8 0 0 1 7.6 0M11 7l10 10M21 7L11 17" class="seat-blocked-cross"/></svg>`
        : '<svg viewBox="0 0 32 30" class="bus-seat-svg" aria-hidden="true"><path d="M2.5 9.5v11.5a5 5 0 0 0 5 5h17a5 5 0 0 0 5-5V9.5" class="seat-frame"/><rect x="5.5" y="2.2" width="21" height="19.2" rx="3.5" class="seat-cushion"/><rect x="7" y="22.2" width="18" height="3.8" rx="1.8" class="seat-backrest"/></svg>';

    const formatSeatPrice = (price) => {
        if (price === null || price === undefined || price === '') {
            return '';
        }
        const numeric = Number(price);
        if (Number.isNaN(numeric)) {
            return '';
        }
        return Number.isInteger(numeric) ? String(numeric) : numeric.toFixed(2);
    };

    const populateTileContent = (tile, item, isPreview = false) => {
        const rotation = Number(item.rotation ?? 0);
        const isBlocked = item.type === 'blocked_seat' || item.status === 'blocked';
        const isWomen = item.type === 'ladies_seat' || item.gender_restriction === 'women';
        const isSemi = item.type === 'semi_sleeper';
        const isSleeper = item.type === 'sleeper_berth';
        const isSeat = ['regular_seat', 'semi_sleeper', 'ladies_seat', 'blocked_seat'].includes(item.type);
        const priceText = formatSeatPrice(item.price);
        const seatCode = (item.seat_number ?? '').trim();

        tile.classList.toggle('is-blocked', isBlocked);
        tile.classList.toggle('is-women', isWomen && !isBlocked);
        tile.classList.toggle('is-semi-sleeper', isSemi && !isBlocked);
        tile.style.transform = '';
        tile.replaceChildren();

        if (isSleeper) {
            const shape = document.createElement('span');
            const isHorizontal = rotation === 90 || rotation === 270;
            shape.className = `bus-berth-shape${isHorizontal ? ' is-horizontal' : ''}${rotation === 180 ? ' pillow-top' : ''}${rotation === 90 ? ' pillow-right' : ''}${rotation === 270 ? ' pillow-left' : ''}`;

            if (isBlocked) {
                shape.innerHTML = blockedCrossSvg;
                if (seatCode) {
                    const code = document.createElement('span');
                    code.className = 'bus-berth-code';
                    code.textContent = seatCode;
                    shape.prepend(code);
                }
            } else {
                if (priceText && seatCode) {
                    const code = document.createElement('span');
                    code.className = 'bus-berth-code';
                    code.textContent = seatCode;
                    shape.append(code);
                }
                const pillow = document.createElement('span');
                pillow.className = 'bus-berth-pillow';
                shape.append(pillow);
            }

            const caption = document.createElement('span');
            caption.className = 'bus-tile-caption';
            caption.textContent = isBlocked ? 'Blocked' : (priceText ? `₹${priceText}` : (seatCode || 'Berth'));
            tile.append(shape, caption);
            return;
        }

        if (isSeat) {
            const shape = document.createElement('span');
            shape.className = 'bus-seat-shape';
            const iconWrap = document.createElement('span');
            iconWrap.className = 'bus-seat-svg-wrap';
            iconWrap.style.transform = `rotate(${rotation}deg)`;
            iconWrap.innerHTML = seatIconSvg(isBlocked);
            shape.append(iconWrap);

            if ((priceText || isBlocked) && seatCode) {
                const code = document.createElement('span');
                code.className = 'bus-seat-code';
                code.textContent = seatCode;
                shape.append(code);
            }

            const caption = document.createElement('span');
            caption.className = 'bus-tile-caption';
            caption.textContent = isBlocked ? 'Blocked' : (priceText ? `₹${priceText}` : (seatCode || 'Seat'));
            tile.append(shape, caption);
            return;
        }

        if (item.type === 'aisle' || item.type === 'space') {
            if (!isPreview) {
                const label = document.createElement('span');
                label.className = 'bus-space-label';
                label.textContent = item.label || seatLabel(item.type);
                tile.append(label);
            }
            return;
        }

        const iconMap = {
            conductor: 'bi-person-badge',
            stair: 'bi-bar-chart-steps',
            toilet: 'bi-badge-wc',
            pantry: 'bi-cup-hot',
        };
        const facility = document.createElement('span');
        facility.className = 'bus-facility-badge';
        facility.style.transform = `rotate(${rotation}deg)`;
        const icon = document.createElement('i');
        icon.className = `bi ${iconMap[item.type] ?? 'bi-grid-3x3'}`;
        icon.setAttribute('aria-hidden', 'true');
        const text = document.createElement('span');
        text.textContent = item.label || seatLabel(item.type);
        facility.append(icon, text);
        tile.append(facility);
    };

    const itemPosition = (row, column, layout) => ({
        x: Math.round(((row - 0.5) / layout.rows) * 10000) / 100,
        y: Math.round(((column - 0.5) / layout.columns) * 10000) / 100,
    });

    const renderDriverBay = () => {
        if (!driverBay) {
            return;
        }
        driverBay.replaceChildren();
        const driver = currentLayout().items.find((item) => item.type === 'driver');
        if (driver) {
            const marker = document.createElement('button');
            marker.type = 'button';
            marker.className = `bus-driver-marker${driver.id === selectedItemId ? ' selected' : ''}`;
            marker.dataset.itemId = driver.id;
            marker.draggable = true;
            marker.innerHTML = steeringWheelSvg;
            marker.title = 'Driver position at the front of the bus';
            marker.setAttribute('aria-label', 'Driver');
            driverBay.append(marker);
        } else if (activeDeck === 1) {
            const placeholder = document.createElement('span');
            placeholder.className = 'bus-driver-placeholder';
            placeholder.innerHTML = steeringWheelSvg;
            placeholder.title = 'Driver bay';
            driverBay.append(placeholder);
        }
    };

    const isFrontCabinToilet = (item) => item.type === 'toilet' && item.side === 'front';

    const renderToiletBay = () => {
        if (!toiletBay) {
            return;
        }
        toiletBay.replaceChildren();
        const layout = currentLayout();
        const frontToilet = layout.items.find(isFrontCabinToilet);
        const cabinRow = toiletBay.closest('.bus-cabin-row');

        if (frontToilet) {
            cabinRow?.removeAttribute('hidden');
            const marker = document.createElement('button');
            marker.type = 'button';
            marker.className = `bus-toilet-marker${frontToilet.id === selectedItemId ? ' selected' : ''}`;
            marker.dataset.itemId = frontToilet.id;
            marker.draggable = true;
            const icon = document.createElement('i');
            icon.className = 'bi bi-badge-wc';
            icon.setAttribute('aria-hidden', 'true');
            const text = document.createElement('span');
            text.textContent = frontToilet.label || 'Toilet';
            marker.append(icon, text);
            marker.title = 'Toilet behind driver seat (outside seat allocation box)';
            toiletBay.append(marker);
        } else if (activeDeck === 1) {
            cabinRow?.removeAttribute('hidden');
            const placeholder = document.createElement('span');
            placeholder.className = 'bus-toilet-placeholder';
            placeholder.innerHTML = '<i class="bi bi-badge-wc" aria-hidden="true"></i><span>Toilet bay</span>';
            placeholder.title = 'Drop or click with Toilet selected to place behind driver seat';
            toiletBay.append(placeholder);
        } else {
            cabinRow?.setAttribute('hidden', '');
        }
    };

    const renderBoundaryItems = () => {
        floorPlan?.querySelectorAll('[data-exit-rail]').forEach((rail) => rail.replaceChildren());
        currentLayout().items.filter((item) => item.type === 'emergency_exit').forEach((item) => {
            const side = ['left', 'right', 'front', 'rear'].includes(item.side) ? item.side : 'left';
            const rail = floorPlan?.querySelector(`[data-exit-rail="${side}"]`);
            if (!rail) {
                return;
            }
            const marker = document.createElement('button');
            marker.type = 'button';
            marker.className = `bus-exit-marker bus-exit-${side}${item.id === selectedItemId ? ' selected' : ''}`;
            marker.dataset.itemId = item.id;
            marker.draggable = true;
            marker.style.setProperty('--edge-position', `${Math.max(0, Math.min(100, Number(item.side_position ?? item.x ?? 50)))}%`);
            const bar = document.createElement('span');
            bar.className = 'bus-exit-bar';
            const label = document.createElement('span');
            label.className = 'bus-exit-label';
            label.textContent = item.label || 'Emergency Exit';
            marker.append(bar, label);
            marker.title = `${item.label || 'Emergency Exit'} on ${side} edge. Drag onto a seat row to reposition.`;
            rail.append(marker);
        });
    };

    const renderGrid = () => {
        const layout = currentLayout();
        if (!grid) {
            return;
        }

        grid.style.setProperty('--editor-rows', String(layout.rows));
        grid.style.setProperty('--editor-columns', String(layout.columns));
        grid.replaceChildren();

        for (let row = 1; row <= layout.rows; row++) {
            for (let column = 1; column <= layout.columns; column++) {
                const cell = document.createElement('div');
                cell.className = 'layout-cell';
                cell.dataset.gridRow = String(row);
                cell.dataset.gridColumn = String(column);
                cell.style.gridRow = String(row);
                cell.style.gridColumn = String(column);
                cell.setAttribute('aria-label', `Row ${row}, column ${column}`);
                cell.tabIndex = 0;
                const item = layout.items.find((layoutItem) => layoutItem.row === row
                    && layoutItem.column === column
                    && !['emergency_exit', 'driver'].includes(layoutItem.type)
                    && !isFrontCabinToilet(layoutItem));

                if (item) {
                    const tile = document.createElement('button');
                    tile.type = 'button';
                    tile.className = `layout-editor-item item-${item.type}${item.id === selectedItemId ? ' selected' : ''}`;
                    tile.dataset.itemId = item.id;
                    tile.draggable = true;
                    populateTileContent(tile, item, false);
                    tile.title = `${seatLabel(item.type)}${item.seat_number ? ` ${item.seat_number}` : ''}${item.price !== null && item.price !== '' && item.price !== undefined ? ` · ₹${formatSeatPrice(item.price)}` : ''} · Row ${row}, Column ${column}`;
                    cell.append(tile);
                } else {
                    cell.classList.add('layout-cell-empty');
                    cell.textContent = '+';
                }

                grid.append(cell);
            }
        }

        if (deckTitle) {
            deckTitle.textContent = layout.layout_name || (activeDeck === 1 ? 'Lower deck' : 'Upper deck');
        }
        renderDriverBay();
        renderToiletBay();
        renderBoundaryItems();

        const summary = form.querySelector('[data-grid-summary]');
        if (summary) {
            summary.textContent = `${layout.rows} rows × ${layout.columns} columns · Deck ${activeDeck}`;
        }
        nameInput.value = layout.layout_name;
        modeInput.value = layout.mode;
        rowsInput.value = String(layout.rows);
        columnsInput.value = String(layout.columns);
        renderProperties();
        updateCapacity();
    };

    const syncPaletteHighlight = () => {
        document.querySelectorAll('[data-palette-type]').forEach((paletteItem) => {
            paletteItem.classList.toggle('selected', paletteItem.dataset.paletteType === selectedPaletteType);
        });
        floorPlan?.classList.toggle('placing-exit', selectedPaletteType === 'emergency_exit');
        floorPlan?.classList.toggle('placing-toilet', selectedPaletteType === 'toilet');
    };

    const addItemToCell = (type, row, column, exitOptions = null) => {
        const layout = currentLayout();
        const isFrontToilet = type === 'toilet' && exitOptions?.side === 'front';
        if (type === 'driver' && activeDeck !== 1) {
            window.alert('The driver position belongs on the lower deck at the front of the bus.');
            return;
        }
        if (type === 'driver' && layouts.some((deck) => deck.items.some((item) => item.type === 'driver'))) {
            selectedItemId = layouts.flatMap((deck) => deck.items).find((item) => item.type === 'driver').id;
            renderGrid();
            return;
        }
        if (isFrontToilet) {
            const existingFrontToilet = layout.items.find(isFrontCabinToilet);
            if (existingFrontToilet) {
                selectedItemId = existingFrontToilet.id;
                selectedPaletteType = null;
                syncPaletteHighlight();
                renderGrid();
                return;
            }
        }
        if (!['driver', 'emergency_exit'].includes(type) && !isFrontToilet
            && layout.items.some((item) => item.row === row && item.column === column && !['driver', 'emergency_exit'].includes(item.type) && !isFrontCabinToilet(item))) {
            return;
        }

        const item = createItem(type, row, column, exitOptions);
        layout.items.push(item);
        selectedItemId = item.id;
        selectedPaletteType = null;
        syncPaletteHighlight();
        renderGrid();
    };

    const exitPositionFromRailEvent = (rail, event, layout) => {
        const side = ['left', 'right', 'front', 'rear'].includes(rail.dataset.exitRail) ? rail.dataset.exitRail : 'left';
        const rect = rail.getBoundingClientRect();
        const isVertical = side === 'left' || side === 'right';
        const ratio = isVertical
            ? (rect.height > 0 ? (event.clientY - rect.top) / rect.height : 0.5)
            : (rect.width > 0 ? (event.clientX - rect.left) / rect.width : 0.5);
        const sidePosition = Math.round(Math.max(8, Math.min(92, ratio * 100)) * 100) / 100;
        const row = isVertical
            ? Math.max(1, Math.min(layout.rows, Math.round((sidePosition / 100) * layout.rows + 0.5)))
            : (side === 'front' ? 1 : layout.rows);
        const column = isVertical
            ? (side === 'left' ? 1 : layout.columns)
            : Math.max(1, Math.min(layout.columns, Math.round((sidePosition / 100) * layout.columns + 0.5)));

        return { side, side_position: sidePosition, row, column };
    };

    document.querySelectorAll('[data-palette-type]').forEach((button) => {
        button.addEventListener('click', () => {
            selectedPaletteType = selectedPaletteType === button.dataset.paletteType ? null : button.dataset.paletteType;
            syncPaletteHighlight();
        });

        button.addEventListener('dragstart', (event) => {
            draggedPaletteType = button.dataset.paletteType;
            floorPlan?.classList.toggle('placing-exit', draggedPaletteType === 'emergency_exit');
            floorPlan?.classList.toggle('placing-toilet', draggedPaletteType === 'toilet');
            event.dataTransfer?.setData('text/plain', draggedPaletteType);
            if (event.dataTransfer) {
                event.dataTransfer.effectAllowed = 'copy';
            }
        });
        button.addEventListener('dragend', () => {
            draggedPaletteType = null;
            syncPaletteHighlight();
        });
    });

    floorPlan?.addEventListener('click', (event) => {
        const tile = event.target.closest('[data-item-id]');
        const rail = event.target.closest('[data-exit-rail]');
        const targetToiletBay = event.target.closest('[data-toilet-bay]');
        const cell = event.target.closest('[data-grid-row]');

        if (tile) {
            if (selectedPaletteType && ['driver', 'emergency_exit'].includes(selectedPaletteType)) {
                const placedItem = currentLayout().items.find((item) => item.id === tile.dataset.itemId);
                if (placedItem) {
                    addItemToCell(selectedPaletteType, placedItem.row, placedItem.column);
                    return;
                }
            }
            selectedItemId = tile.dataset.itemId;
            renderGrid();
            return;
        }
        if (targetToiletBay && selectedPaletteType === 'toilet') {
            const layout = currentLayout();
            addItemToCell('toilet', 1, layout.columns, { side: 'front' });
            return;
        }
        if (rail && selectedPaletteType === 'emergency_exit') {
            const exitTarget = exitPositionFromRailEvent(rail, event, currentLayout());
            addItemToCell('emergency_exit', exitTarget.row, exitTarget.column, {
                side: exitTarget.side,
                side_position: exitTarget.side_position,
            });
            return;
        }
        if (cell && selectedPaletteType) {
            addItemToCell(selectedPaletteType, Number(cell.dataset.gridRow), Number(cell.dataset.gridColumn));
        }
    });

    grid?.addEventListener('keydown', (event) => {
        const cell = event.target.closest('[data-grid-row]');
        if (cell && (event.key === 'Enter' || event.key === ' ') && selectedPaletteType) {
            event.preventDefault();
            addItemToCell(selectedPaletteType, Number(cell.dataset.gridRow), Number(cell.dataset.gridColumn));
        }
    });

    floorPlan?.addEventListener('dragstart', (event) => {
        const tile = event.target.closest('[data-item-id]');
        if (!tile) {
            return;
        }

        draggedItemId = tile.dataset.itemId;
        const draggedItem = currentLayout().items.find((item) => item.id === draggedItemId);
        floorPlan?.classList.toggle('placing-exit', draggedItem?.type === 'emergency_exit');
        floorPlan?.classList.toggle('placing-toilet', draggedItem?.type === 'toilet');
        event.dataTransfer?.setData('text/plain', draggedItemId);
        if (event.dataTransfer) {
            event.dataTransfer.effectAllowed = 'move';
        }
    });

    floorPlan?.addEventListener('dragend', () => {
        draggedItemId = null;
        syncPaletteHighlight();
    });

    floorPlan?.addEventListener('dragover', (event) => {
        const overCell = Boolean(event.target.closest('[data-grid-row]'));
        const overRail = Boolean(event.target.closest('[data-exit-rail]'));
        const overToiletBay = Boolean(event.target.closest('[data-toilet-bay]'));
        const draggedItem = draggedItemId ? currentLayout().items.find((item) => item.id === draggedItemId) : null;
        const canDropOnRail = overRail && (draggedPaletteType === 'emergency_exit' || draggedItem?.type === 'emergency_exit');
        const canDropOnToiletBay = overToiletBay && (draggedPaletteType === 'toilet' || draggedItem?.type === 'toilet');

        if (overCell || canDropOnRail || canDropOnToiletBay) {
            event.preventDefault();
            if (event.dataTransfer) {
                event.dataTransfer.dropEffect = draggedItemId ? 'move' : 'copy';
            }
        }
    });

    floorPlan?.addEventListener('drop', (event) => {
        const rail = event.target.closest('[data-exit-rail]');
        const targetToiletBay = event.target.closest('[data-toilet-bay]');
        const cell = event.target.closest('[data-grid-row]');
        const layout = currentLayout();

        if (targetToiletBay) {
            const draggedItem = draggedItemId ? layout.items.find((item) => item.id === draggedItemId) : null;
            if (draggedItem?.type === 'toilet') {
                event.preventDefault();
                draggedItem.row = 1;
                draggedItem.column = layout.columns;
                const position = itemPosition(1, layout.columns, layout);
                draggedItem.x = position.x;
                draggedItem.y = position.y;
                draggedItem.side = 'front';
                draggedItem.side_position = null;
                selectedItemId = draggedItem.id;
                renderGrid();
            } else if (draggedPaletteType === 'toilet') {
                event.preventDefault();
                addItemToCell('toilet', 1, layout.columns, { side: 'front' });
            }
            draggedItemId = null;
            draggedPaletteType = null;
            syncPaletteHighlight();
            return;
        }

        if (rail) {
            const draggedItem = draggedItemId ? layout.items.find((item) => item.id === draggedItemId) : null;
            if (draggedItem?.type === 'emergency_exit') {
                event.preventDefault();
                const exitTarget = exitPositionFromRailEvent(rail, event, layout);
                draggedItem.row = exitTarget.row;
                draggedItem.column = exitTarget.column;
                const position = itemPosition(exitTarget.row, exitTarget.column, layout);
                draggedItem.x = position.x;
                draggedItem.y = position.y;
                draggedItem.side = exitTarget.side;
                draggedItem.side_position = nonOverlappingExitPosition(layout, exitTarget.side, exitTarget.side_position, draggedItem.id);
                selectedItemId = draggedItem.id;
                renderGrid();
            } else if (draggedPaletteType === 'emergency_exit') {
                event.preventDefault();
                const exitTarget = exitPositionFromRailEvent(rail, event, layout);
                addItemToCell('emergency_exit', exitTarget.row, exitTarget.column, {
                    side: exitTarget.side,
                    side_position: exitTarget.side_position,
                });
            }
            draggedItemId = null;
            draggedPaletteType = null;
            syncPaletteHighlight();
            return;
        }

        if (!cell) {
            return;
        }
        event.preventDefault();
        const row = Number(cell.dataset.gridRow);
        const column = Number(cell.dataset.gridColumn);
        const existingAtTarget = layout.items.find((item) => item.row === row && item.column === column && !['driver', 'emergency_exit'].includes(item.type) && !isFrontCabinToilet(item));

        if (draggedItemId) {
            const draggedItem = layout.items.find((item) => item.id === draggedItemId);
            if (draggedItem?.type === 'driver') {
                selectedItemId = draggedItemId;
                renderGrid();
            } else if (draggedItem && (!existingAtTarget || existingAtTarget.id === draggedItemId || draggedItem.type === 'emergency_exit')) {
                draggedItem.row = row;
                draggedItem.column = column;
                const position = itemPosition(row, column, layout);
                draggedItem.x = position.x;
                draggedItem.y = position.y;
                if (draggedItem.type === 'toilet') {
                    draggedItem.side = null;
                }
                if (draggedItem.type === 'emergency_exit') {
                    const nextSide = defaultExitSide(row, column, layout);
                    draggedItem.side = nextSide;
                    draggedItem.side_position = nonOverlappingExitPosition(
                        layout,
                        nextSide,
                        ['left', 'right'].includes(nextSide) ? position.x : position.y,
                        draggedItem.id,
                    );
                }
                selectedItemId = draggedItemId;
                renderGrid();
            }
        } else if (draggedPaletteType) {
            addItemToCell(draggedPaletteType, row, column);
        }

        draggedItemId = null;
        draggedPaletteType = null;
        syncPaletteHighlight();
    });

    const applyPropertyUpdate = (control) => {
        const layout = currentLayout();
        const item = layout.items.find((layoutItem) => layoutItem.id === selectedItemId);
        if (!item) {
            return;
        }

        const property = control.dataset.property;
        if (property === 'price') {
            item.price = control.value === '' ? null : Number(control.value);
        } else if (property === 'rotation') {
            item.rotation = Number(control.value);
        } else if (property === 'side_position') {
            if (control.value === '') {
                return;
            }
            item.side_position = Math.max(0, Math.min(100, Number(control.value)));
        } else {
            item[property] = control.value;
        }

        if (item.type === 'emergency_exit' && property === 'side') {
            const rawPos = ['left', 'right'].includes(item.side) ? item.x : item.y;
            item.side_position = nonOverlappingExitPosition(layout, item.side, rawPos, item.id);
        }
        renderGrid();
    };

    form.querySelectorAll('[data-property]').forEach((control) => {
        control.addEventListener('input', () => applyPropertyUpdate(control));
        control.addEventListener('change', () => applyPropertyUpdate(control));
    });

    form.querySelector('[data-remove-item]')?.addEventListener('click', () => {
        currentLayout().items = currentLayout().items.filter((item) => item.id !== selectedItemId);
        selectedItemId = null;
        renderGrid();
    });

    nameInput?.addEventListener('input', () => {
        currentLayout().layout_name = nameInput.value;
        if (deckTitle) {
            deckTitle.textContent = nameInput.value || (activeDeck === 1 ? 'Lower deck' : 'Upper deck');
        }
    });
    modeInput?.addEventListener('change', () => {
        currentLayout().mode = modeInput.value;
    });

    form.querySelector('[data-apply-grid]')?.addEventListener('click', () => {
        const rows = Number(rowsInput.value);
        const columns = Number(columnsInput.value);
        if (!Number.isInteger(rows) || rows < 1 || rows > 20 || !Number.isInteger(columns) || columns < 1 || columns > 12) {
            window.alert('Grid dimensions must be between 1–20 rows and 1–12 columns.');
            return;
        }
        if (currentLayout().items.some((item) => item.row > rows || item.column > columns)) {
            window.alert('Move or remove elements beyond the new grid size before resizing.');
            return;
        }
        currentLayout().rows = rows;
        currentLayout().columns = columns;
        renderGrid();
    });

    document.querySelectorAll('[data-deck-tab]').forEach((tab) => {
        tab.addEventListener('click', () => {
            activeDeck = Number(tab.dataset.deckTab);
            selectedItemId = null;
            document.querySelectorAll('[data-deck-tab]').forEach((deckTab) => {
                const active = deckTab === tab;
                deckTab.classList.toggle('active', active);
                deckTab.setAttribute('aria-selected', String(active));
            });
            renderGrid();
        });
    });

    const previewDialog = document.querySelector('[data-layout-preview-dialog]');
    document.querySelector('[data-layout-preview]')?.addEventListener('click', () => {
        const preview = document.querySelector('[data-preview-decks]');
        if (!preview || !previewDialog) {
            return;
        }
        preview.replaceChildren();
        layouts.forEach((layout) => {
            const deck = document.createElement('section');
            deck.className = 'layout-preview-deck';
            const floorPlanPreview = document.createElement('div');
            floorPlanPreview.className = 'bus-floor-plan bus-deck-card bus-floor-plan-preview';
            const front = document.createElement('div');
            front.className = 'bus-front-cap';
            const title = document.createElement('span');
            title.className = 'bus-deck-title';
            title.textContent = layout.layout_name || (layout.deck_number === 1 ? 'Lower deck' : 'Upper deck');
            const driverBayPreview = document.createElement('div');
            driverBayPreview.className = 'bus-driver-bay';
            front.append(title, driverBayPreview);

            const driver = layout.items.find((item) => item.type === 'driver');
            if (driver) {
                driverBayPreview.innerHTML = `<span class="bus-driver-marker bus-driver-static">${steeringWheelSvg}</span>`;
            } else if (layout.deck_number === 1) {
                driverBayPreview.innerHTML = `<span class="bus-driver-placeholder">${steeringWheelSvg}</span>`;
            }

            const frontToilet = layout.items.find(isFrontCabinToilet);
            let cabinRow = null;
            if (frontToilet) {
                cabinRow = document.createElement('div');
                cabinRow.className = 'bus-cabin-row';
                const toiletBayPreview = document.createElement('div');
                toiletBayPreview.className = 'bus-toilet-bay';
                const toiletMarker = document.createElement('span');
                toiletMarker.className = 'bus-toilet-marker bus-toilet-static';
                const toiletIcon = document.createElement('i');
                toiletIcon.className = 'bi bi-badge-wc';
                toiletIcon.setAttribute('aria-hidden', 'true');
                const toiletLabel = document.createElement('span');
                toiletLabel.textContent = frontToilet.label || 'Toilet';
                toiletMarker.append(toiletIcon, toiletLabel);
                toiletBayPreview.append(toiletMarker);
                cabinRow.append(toiletBayPreview);
            }

            const body = document.createElement('div');
            body.className = 'bus-plan-body';
            body.innerHTML = '<div class="bus-front-exits"></div><div class="bus-window-rail bus-window-rail-left"></div><div class="bus-preview-grid"></div><div class="bus-window-rail bus-window-rail-right"></div>';
            const rear = document.createElement('div');
            rear.className = 'bus-rear-cap';
            rear.innerHTML = '<span class="bus-cap-label">REAR</span><div class="bus-rear-exits"></div>';
            const planRails = {
                left: body.querySelector('.bus-window-rail-left'),
                right: body.querySelector('.bus-window-rail-right'),
                front: body.querySelector('.bus-front-exits'),
                rear: rear.querySelector('.bus-rear-exits'),
            };
            const deckGrid = body.querySelector('.bus-preview-grid');
            deckGrid.style.setProperty('--editor-rows', String(layout.rows));
            deckGrid.style.setProperty('--editor-columns', String(layout.columns));
            layout.items.filter((item) => item.type !== 'emergency_exit' && item.type !== 'driver' && !isFrontCabinToilet(item)).forEach((item) => {
                const tile = document.createElement('span');
                tile.className = `bus-preview-tile item-${item.type}`;
                tile.style.gridRow = String(item.row);
                tile.style.gridColumn = String(item.column);
                populateTileContent(tile, item, true);
                deckGrid.append(tile);
            });
            layout.items.filter((item) => item.type === 'emergency_exit').forEach((item) => {
                const side = ['left', 'right', 'front', 'rear'].includes(item.side) ? item.side : 'left';
                const marker = document.createElement('span');
                marker.className = `bus-exit-marker bus-exit-marker-static bus-exit-${side}`;
                marker.style.setProperty('--edge-position', `${Number(item.side_position ?? item.x ?? 50)}%`);
                const bar = document.createElement('span');
                bar.className = 'bus-exit-bar';
                const label = document.createElement('span');
                label.className = 'bus-exit-label';
                label.textContent = item.label || 'Emergency Exit';
                marker.append(bar, label);
                planRails[side].append(marker);
            });
            floorPlanPreview.append(front);
            if (cabinRow) {
                floorPlanPreview.append(cabinRow);
            }
            floorPlanPreview.append(body, rear);
            deck.append(floorPlanPreview);
            preview.append(deck);
        });
        previewDialog.showModal();
    });
    document.querySelector('[data-close-preview]')?.addEventListener('click', () => previewDialog?.close());

    form.addEventListener('submit', (event) => {
        const seatNumbers = [];
        for (const layout of layouts) {
            for (const item of layout.items) {
                if (isSeatType(item.type)) {
                    const number = (item.seat_number ?? '').trim().toLowerCase();
                    if (!number || seatNumbers.includes(number)) {
                        event.preventDefault();
                        selectedItemId = item.id;
                        activeDeck = layout.deck_number;
                        renderGrid();
                        window.alert(number ? `Seat number "${item.seat_number}" is duplicated. Each seat and berth needs a unique number.` : 'Every seat and berth needs a number.');
                        return;
                    }
                    seatNumbers.push(number);
                }
            }
        }
        payloadInput.value = JSON.stringify(layouts);
        const submitButton = form.querySelector('button[type="submit"]');
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Saving layout...';
        }
    });

    renderGrid();
});
