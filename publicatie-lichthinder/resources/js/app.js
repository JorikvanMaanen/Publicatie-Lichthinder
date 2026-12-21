const MAX_COVER_SIZE = 4.5 * 1024 * 1024;
const MAX_COVER_DIMENSION = 2560;

const resizeCoverImage = async (file) => {
    const bitmap = await createImageBitmap(file);

    try {
        let width = Math.min(bitmap.width, MAX_COVER_DIMENSION);
        let height = Math.min(bitmap.height, MAX_COVER_DIMENSION);
        const dimensionScale = Math.min(width / bitmap.width, height / bitmap.height);

        width = Math.max(1, Math.round(bitmap.width * dimensionScale));
        height = Math.max(1, Math.round(bitmap.height * dimensionScale));

        if (file.size <= MAX_COVER_SIZE && width === bitmap.width && height === bitmap.height) {
            return file;
        }

        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d');

        if (!context) {
            throw new Error('Canvas rendering is unavailable.');
        }

        let blob;

        while (true) {
            canvas.width = width;
            canvas.height = height;
            context.drawImage(bitmap, 0, 0, width, height);
            blob = await new Promise((resolve, reject) => {
                canvas.toBlob((result) => {
                    if (result) {
                        resolve(result);
                    } else {
                        reject(new Error('The cover image could not be encoded.'));
                    }
                }, file.type, 0.85);
            });

            if (blob.size <= MAX_COVER_SIZE) {
                break;
            }

            if (width === 1 && height === 1) {
                throw new Error('The cover image could not be reduced below the upload limit.');
            }

            const sizeScale = Math.min(0.8, Math.sqrt(MAX_COVER_SIZE / blob.size) * 0.9);
            width = Math.max(1, Math.floor(width * sizeScale));
            height = Math.max(1, Math.floor(height * sizeScale));
        }

        const type = blob.type || file.type;
        const extension = {
            'image/jpeg': 'jpg',
            'image/png': 'png',
            'image/webp': 'webp',
        }[type] ?? 'png';

        return new File(
            [blob],
            `${file.name.replace(/\.[^.]+$/, '')}.${extension}`,
            { type, lastModified: file.lastModified },
        );
    } finally {
        bitmap.close();
    }
};

// Chapter and tab names longer than 50 characters end in an ellipsis; the full name shows on hover.
const truncateTitle = (title, max = 50) => (title.length > max ? `${title.slice(0, max).trimEnd()}…` : title);

// Color 0 is the original grey; 1-360 is a hue on the color wheel.
const watermarkColor = (color) => (color > 0 ? `hsl(${color} 70% 35%)` : '#333');

const addWatermarkToCanvas = (canvas, name, timeString, settings = {}) => {
    const { opacity = 24, size = 100, density = 100, color = 0, angle = 30 } = settings;
    const context = canvas.getContext('2d');

    if (!context) {
        return;
    }

    const text = `${name} · ${timeString}`;
    const fontSize = Math.max(12, canvas.width / 60) * (size / 100);

    context.save();
    context.font = `700 ${fontSize}px sans-serif`;
    context.textAlign = 'center';
    context.textBaseline = 'middle';
    context.globalAlpha = opacity / 100;

    context.lineWidth = Math.max(2, fontSize * 0.12);
    context.lineJoin = 'round';
    context.strokeStyle = '#fff';
    context.fillStyle = watermarkColor(color);

    const stepX = (context.measureText(text).width + fontSize * 5) * (100 / density);
    const stepY = fontSize * 9 * (100 / density);
    const patternWidth = canvas.width + canvas.height;
    const patternHeight = canvas.width + canvas.height;

    context.translate(canvas.width / 2, canvas.height / 2);
    context.rotate((-angle * Math.PI) / 180);

    for (let y = -patternHeight; y < patternHeight; y += stepY) {
        for (let x = -patternWidth; x < patternWidth; x += stepX) {
            context.save();
            context.translate(x, y);
            context.strokeText(text, 0, 0);
            context.fillText(text, 0, 0);
            context.restore();
        }
    }

    context.restore();
};

const inspectPdfFile = async (pdfFile, pdfjs, generateThumbnail) => {
    const loadingTask = pdfjs.getDocument({ data: await pdfFile.arrayBuffer() });
    const pdf = await loadingTask.promise;

    try {
        let thumbnail = null;

        if (generateThumbnail) {
            const page = await pdf.getPage(1);
            const baseViewport = page.getViewport({ scale: 1 });
            const viewport = page.getViewport({ scale: Math.min(1, 600 / baseViewport.width) });
            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d');

            if (!context) {
                throw new Error('Canvas rendering is unavailable.');
            }

            canvas.width = Math.ceil(viewport.width);
            canvas.height = Math.ceil(viewport.height);

            await page.render({
                canvas,
                canvasContext: context,
                viewport,
                background: 'rgb(255, 255, 255)',
            }).promise;

            thumbnail = await new Promise((resolve, reject) => {
                canvas.toBlob((result) => {
                    if (result) {
                        resolve(result);
                    } else {
                        reject(new Error('The PDF thumbnail could not be encoded.'));
                    }
                }, 'image/png');
            });
        }

        return { thumbnail };
    } finally {
        await loadingTask.destroy();
    }
};

const createPdfSearchIndex = (items) => {
    let text = '';
    const positions = [];

    items.forEach((item, itemIndex) => {
        for (let sourceIndex = 0; sourceIndex < item.length;) {
            const character = String.fromCodePoint(item.codePointAt(sourceIndex));

            if (/\s/u.test(character)) {
                if (text && !text.endsWith(' ')) {
                    text += ' ';
                    positions.push(null);
                }
            } else {
                const normalizedCharacter = character.toLowerCase();
                text += normalizedCharacter;
                for (let index = 0; index < normalizedCharacter.length; index++) {
                    positions.push({ itemIndex, sourceIndex, sourceLength: character.length });
                }
            }

            sourceIndex += character.length;
        }

        if (itemIndex < items.length - 1 && text && !text.endsWith(' ')) {
            text += ' ';
            positions.push(null);
        }
    });

    return { text: text.trim(), positions };
};

const highlightPdfText = (pageData, query) => {
    const { text, positions } = createPdfSearchIndex(pageData.searchItems);
    const sourceIndexesByItem = new Map();
    let searchIndex = 0;

    while (query && searchIndex < text.length) {
        const matchStart = text.indexOf(query, searchIndex);

        if (matchStart === -1) {
            break;
        }

        for (let index = matchStart; index < matchStart + query.length; index++) {
            const position = positions[index];

            if (!position) {
                continue;
            }

            if (!sourceIndexesByItem.has(position.itemIndex)) {
                sourceIndexesByItem.set(position.itemIndex, new Set());
            }

            for (let offset = 0; offset < position.sourceLength; offset++) {
                sourceIndexesByItem.get(position.itemIndex).add(position.sourceIndex + offset);
            }
        }

        searchIndex = matchStart + query.length;
    }

    pageData.textDivs.forEach((textDiv, itemIndex) => {
        const originalText = pageData.searchItems[itemIndex];
        const sourceIndexes = [...(sourceIndexesByItem.get(itemIndex) || [])].sort((a, b) => a - b);
        const fragment = document.createDocumentFragment();
        let textStart = 0;

        sourceIndexes.forEach((sourceIndex, index) => {
            if (index > 0 && sourceIndexes[index - 1] + 1 === sourceIndex) {
                return;
            }

            if (sourceIndex > textStart) {
                fragment.append(document.createTextNode(originalText.slice(textStart, sourceIndex)));
            }

            let rangeEnd = sourceIndex + 1;
            while (index + 1 < sourceIndexes.length && sourceIndexes[index + 1] === rangeEnd) {
                index++;
                rangeEnd++;
            }

            const highlight = document.createElement('mark');
            highlight.className = 'pdf-search-match';
            highlight.textContent = originalText.slice(sourceIndex, rangeEnd);
            fragment.append(highlight);
            textStart = rangeEnd;
        });

        if (textStart < originalText.length) {
            fragment.append(document.createTextNode(originalText.slice(textStart)));
        }

        textDiv.replaceChildren(fragment);
    });
};

const initializePdfUpload = () => {
    const form = document.querySelector('[data-pdf-upload-form]');

    if (!form || form.dataset.initialized) {
        return;
    }

    form.dataset.initialized = 'true';

    const pdfInput = form.querySelector('input[name="pdf"]');
    const thumbnailInput = form.querySelector('input[name="thumbnail"]');
    const coverInput = form.querySelector('input[name="cover"]');
    const status = form.querySelector('[data-thumbnail-status]');
    let pdfProcessingPromise = Promise.resolve(false);
    let selectedFile = null;

    pdfInput.addEventListener('change', () => {
        selectedFile = pdfInput.files[0] ?? null;
        const file = selectedFile;
        thumbnailInput.value = '';
        status.textContent = status.dataset.emptyMessage;

        if (!file) {
            pdfProcessingPromise = Promise.resolve(false);
            return;
        }

        status.textContent = status.dataset.loadingMessage;
        pdfProcessingPromise = Promise.all([
            import('pdfjs-dist'),
            import('pdfjs-dist/build/pdf.worker.min.mjs?url'),
        ]).then(async ([pdfjs, worker]) => {
            pdfjs.GlobalWorkerOptions.workerSrc = worker.default;

            const { thumbnail } = await inspectPdfFile(file, pdfjs, coverInput.files.length === 0);

            if (pdfInput.files[0] !== file) {
                return false;
            }

            if (thumbnail && coverInput.files.length === 0) {
                const transfer = new DataTransfer();
                transfer.items.add(new File([thumbnail], 'thumbnail.png', { type: 'image/png' }));
                thumbnailInput.files = transfer.files;
            }

            status.textContent = coverInput.files.length > 0
                ? status.dataset.coverReadyMessage
                : status.dataset.readyMessage;

            return true;
        }).catch((error) => {
            console.warn('Could not read the PDF for the cover preview.', error);
            if (pdfInput.files[0] === file) {
                status.textContent = status.dataset.previewErrorMessage;
            }

            return false;
        });
    });

    coverInput.addEventListener('change', async () => {
        if (coverInput.files.length > 0) {
            thumbnailInput.value = '';

            const originalCover = coverInput.files[0];

            try {
                const resizedCover = await resizeCoverImage(originalCover);

                if (coverInput.files[0] !== originalCover) {
                    return;
                }

                if (resizedCover !== originalCover) {
                    const transfer = new DataTransfer();
                    transfer.items.add(resizedCover);
                    coverInput.files = transfer.files;
                }
            } catch (error) {
                console.warn('Could not resize the selected cover image.', error);
                status.textContent = status.dataset.coverResizeErrorMessage;
                return;
            }

            if (selectedFile && await pdfProcessingPromise) {
                status.textContent = status.dataset.coverReadyMessage;
            } else if (!selectedFile) {
                status.textContent = status.dataset.emptyMessage;
            }

            return;
        }

        if (!selectedFile) {
            return;
        }

        const file = selectedFile;
        status.textContent = status.dataset.loadingMessage;
        pdfProcessingPromise = Promise.all([
            import('pdfjs-dist'),
            import('pdfjs-dist/build/pdf.worker.min.mjs?url'),
        ]).then(async ([pdfjs, worker]) => {
            pdfjs.GlobalWorkerOptions.workerSrc = worker.default;
            const { thumbnail } = await inspectPdfFile(file, pdfjs, true);

            if (pdfInput.files[0] !== file) {
                return false;
            }

            const transfer = new DataTransfer();
            transfer.items.add(new File([thumbnail], 'thumbnail.png', { type: 'image/png' }));
            thumbnailInput.files = transfer.files;
            status.textContent = status.dataset.readyMessage;

            return true;
        }).catch((error) => {
            console.warn('Could not generate the PDF cover thumbnail.', error);
            if (pdfInput.files[0] === file) {
                status.textContent = status.dataset.previewErrorMessage;
            }

            return false;
        });
    });

};

const renderPdfViewer = async (viewer, pdfjs) => {
    try {
        const pdfUrl = viewer.dataset.pdfUrl;
        const searchEnabled = Boolean(viewer.parentElement.querySelector('[data-pdf-search]'));

        if (!pdfUrl) {
            throw new Error('The PDF URL is missing.');
        }

        const pdf = await pdfjs.getDocument({ url: pdfUrl }).promise;
        const errorMessage = viewer.querySelector('[data-pdf-error]');
        const pageLinks = viewer.closest('section')?.querySelector('[data-pdf-pages]');
        const fragment = document.createDocumentFragment();
        const pages = [];
        const watermarkDateTime = new Intl.DateTimeFormat('nl-NL', {
            dateStyle: 'short',
            timeStyle: 'medium',
        }).format(new Date());

        for (let pageNumber = 1; pageNumber <= pdf.numPages; pageNumber++) {
            const pageContainer = document.createElement('div');
            const canvas = document.createElement('canvas');
            const pageLink = document.createElement('a');

            pageContainer.id = `pdf-page-${pageNumber}`;
            pageContainer.className = 'relative z-10 mx-auto mb-4 flex w-fit justify-center overflow-hidden bg-white shadow-sm';
            canvas.className = 'block';
            pageContainer.append(canvas);
            fragment.append(pageContainer);
            pages.push({ pageNumber, pageContainer, canvas, text: '', searchItems: [], textDivs: [] });

            if (pageLinks) {
                pageLink.href = `#pdf-page-${pageNumber}`;
                pageLink.dataset.pdfPage = String(pageNumber);
                pageLink.className = 'w-full rounded-md px-3 py-2 text-left text-sm text-zinc-700 hover:bg-zinc-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent';
                pageLink.textContent = pageLinks.dataset.pageLabel.replace('__page__', pageNumber);
                pageLinks.append(pageLink);
            }
        }

        viewer.insertBefore(fragment, errorMessage);

        // Tabs entered by hand on the edit page come first; otherwise the PDF's own bookmarks.
        const manualTabs = JSON.parse(pageLinks?.dataset.pdfTabs || '[]').filter(({ page }) => page <= pdf.numPages);

        if (manualTabs.length > 0) {
            pageLinks.replaceChildren(...manualTabs.map(({ title, page }) => {
                const link = document.createElement('a');
                link.href = `#pdf-page-${page}`;
                link.dataset.pdfPage = String(page);
                link.textContent = truncateTitle(title);
                link.title = title;
                link.className = 'rounded-md px-2 py-1.5 text-sm text-zinc-700 hover:bg-zinc-200';

                return link;
            }));
        } else {
            pdf.getOutline().then(async (outline) => {
                if (pageLinks && outline?.length) {
                    pageLinks.replaceChildren(await renderPdfOutline(pdf, outline));
                }
            }).catch((error) => console.warn('Could not read the PDF bookmarks.', error));
        }

        // The zoom (+ and -) is remembered in this browser; 1 = the page fits the viewer width.
        const zoomLevels = [0.25, 0.5, 0.75, 1, 1.25, 1.5, 2];
        let zoom = zoomLevels.includes(Number(localStorage.getItem('pdf-zoom'))) ? Number(localStorage.getItem('pdf-zoom')) : 1;
        const getScale = (page) => (Math.min(viewer.clientWidth - 32, 1000) / page.view[2]) * zoom;
        const setPageSize = (pageData) => {
            const baseViewport = pageData.page.getViewport({ scale: 1 });
            pageData.scale = getScale(pageData.page);
            pageData.canvas.style.width = `${Math.floor(baseViewport.width * pageData.scale)}px`;
            pageData.canvas.style.height = `${Math.floor(baseViewport.height * pageData.scale)}px`;
        };

        // Measure every page first, so the scroll height is right before anything is drawn.
        for (const pageData of pages) {
            pageData.page = await pdf.getPage(pageData.pageNumber);
            setPageSize(pageData);

            if (searchEnabled) {
                pageData.textContent = await pageData.page.getTextContent();
                pageData.searchItems = pageData.textContent.items
                    .map((item) => ('str' in item ? item.str : ''))
                    .filter(Boolean);
                pageData.text = createPdfSearchIndex(pageData.searchItems).text;
            }
        }

        // Only pages near the visible area are drawn; pages far away release their canvas memory.
        const renderPage = async (pageData) => {
            const { page, pageContainer, canvas, scale } = pageData;
            const viewport = page.getViewport({ scale: scale * (window.devicePixelRatio || 1) });

            pageData.rendering = true;
            canvas.width = Math.floor(viewport.width);
            canvas.height = Math.floor(viewport.height);

            try {
                await page.render({
                    canvas,
                    canvasContext: canvas.getContext('2d'),
                    viewport,
                    background: 'rgb(255, 255, 255)',
                }).promise;

                addWatermarkToCanvas(canvas, viewer.dataset.watermarkName || 'Gebruiker', watermarkDateTime, JSON.parse(viewer.dataset.watermarkSettings || '{}'));

                if (searchEnabled && pageData.textDivs.length === 0) {
                    const textLayerContainer = document.createElement('div');
                    textLayerContainer.className = 'textLayer';
                    textLayerContainer.style.setProperty('--total-scale-factor', String(scale));
                    pageContainer.append(textLayerContainer);

                    const textLayer = new pdfjs.TextLayer({
                        textContentSource: pageData.textContent,
                        container: textLayerContainer,
                        viewport: page.getViewport({ scale }),
                    });

                    await textLayer.render();
                    pageData.searchItems = textLayer.textContentItemsStr;
                    pageData.textDivs = textLayer.textDivs;
                    pageData.text = createPdfSearchIndex(pageData.searchItems).text;
                    highlightPdfText(pageData, viewer.dataset.pdfSearchQuery || '');
                }
            } finally {
                pageData.rendering = false;
            }

            if (pageData.scale !== scale) {
                pageContainer.querySelector('.textLayer')?.remove();
                pageData.textDivs = [];
            }

            if (!pageData.visible) {
                canvas.width = 0;
            } else if (pageData.scale !== scale) {
                renderPage(pageData);
            }
        };

        const observer = new IntersectionObserver((entries) => {
            for (const entry of entries) {
                const pageData = pages[Number(entry.target.dataset.pageIndex)];
                pageData.visible = entry.isIntersecting;

                if (pageData.rendering) {
                    continue;
                }

                if (entry.isIntersecting && pageData.canvas.width === 0) {
                    renderPage(pageData);
                } else if (!entry.isIntersecting) {
                    pageData.canvas.width = 0;
                }
            }
        }, { root: viewer, rootMargin: '150% 0px' });

        pages.forEach((pageData, index) => {
            pageData.canvas.width = 0;
            pageData.pageContainer.dataset.pageIndex = String(index);
            observer.observe(pageData.pageContainer);
        });

        initializePdfThumbnails(viewer, pages, watermarkDateTime);

        // When the window gets wider or narrower, scale the pages along and redraw the visible ones.
        const rescale = () => {
            const scrollRatio = viewer.scrollTop / (viewer.scrollHeight || 1);

            for (const pageData of pages) {
                setPageSize(pageData);
                pageData.pageContainer.querySelector('.textLayer')?.remove();
                pageData.textDivs = [];

                if (!pageData.rendering) {
                    pageData.canvas.width = 0;

                    if (pageData.visible) {
                        renderPage(pageData);
                    }
                }
            }

            // Stay at the same place in the document after the pages change size.
            viewer.scrollTop = scrollRatio * viewer.scrollHeight;
        };

        let viewerWidth = viewer.clientWidth;
        new ResizeObserver(() => {
            if (viewer.clientWidth !== viewerWidth) {
                viewerWidth = viewer.clientWidth;
                rescale();
            }
        }).observe(viewer);

        const zoomControls = viewer.parentElement.querySelector('[data-pdf-zoom]');
        const showZoom = () => {
            zoomControls.querySelector('[data-pdf-zoom-value]').textContent = `${Math.round(zoom * 100)}%`;
            zoomControls.querySelector('[data-pdf-zoom-step="-1"]').disabled = zoom === zoomLevels[0];
            zoomControls.querySelector('[data-pdf-zoom-step="1"]').disabled = zoom === zoomLevels.at(-1);
        };

        zoomControls?.addEventListener('click', (event) => {
            const step = Number(event.target.closest('[data-pdf-zoom-step]')?.dataset.pdfZoomStep);
            const next = zoomLevels[zoomLevels.indexOf(zoom) + step];

            if (next) {
                zoom = next;
                localStorage.setItem('pdf-zoom', String(zoom));
                showZoom();
                rescale();
            }
        });

        if (zoomControls) {
            zoomControls.hidden = false;
            showZoom();
        }

        initializePdfSearch(viewer, pages);
        viewer.querySelector('[data-pdf-fallback]')?.remove();

        const requestedPage = location.hash
            ? document.getElementById(decodeURIComponent(location.hash.slice(1)))
            : null;

        if (requestedPage && viewer.contains(requestedPage)) {
            viewer.scrollTop = requestedPage.offsetTop;
        }
    } catch (error) {
        console.error('Failed to render PDF.', error);
        viewer.querySelector('[data-pdf-error]')?.classList.remove('hidden');
    }
};

const initializePdfSearch = (viewer, pages) => {
    const input = viewer.parentElement.querySelector('[data-pdf-search]');

    if (!input) {
        return;
    }

    const status = viewer.parentElement.querySelector('[data-pdf-search-status]');
    const previousButton = viewer.parentElement.querySelector('[data-pdf-search-previous]');
    const nextButton = viewer.parentElement.querySelector('[data-pdf-search-next]');
    let matchingPages = [];
    let currentResult = -1;

    const showResult = (index) => {
        currentResult = (index + matchingPages.length) % matchingPages.length;
        const pageNumber = matchingPages[currentResult];
        const page = document.getElementById(`pdf-page-${pageNumber}`);

        viewer.querySelector('[data-pdf-search-highlight]')?.removeAttribute('data-pdf-search-highlight');

        if (page) {
            page.dataset.pdfSearchHighlight = 'true';
            viewer.scrollTo({ top: page.offsetTop, behavior: 'smooth' });
        }

        status.textContent = `Pagina ${pageNumber} van ${pages.length} (${currentResult + 1}/${matchingPages.length})`;
    };

    const updateSearch = () => {
        const query = input.value.trim().replace(/\s+/g, ' ').toLowerCase();
        viewer.dataset.pdfSearchQuery = query;
        pages.forEach((page) => highlightPdfText(page, query));
        matchingPages = query
            ? pages.filter(({ text }) => text.toLowerCase().includes(query)).map(({ pageNumber }) => pageNumber)
            : [];
        currentResult = -1;
        viewer.querySelector('[data-pdf-search-highlight]')?.removeAttribute('data-pdf-search-highlight');
        previousButton.disabled = matchingPages.length === 0;
        nextButton.disabled = matchingPages.length === 0;

        if (matchingPages.length === 0) {
            status.textContent = query ? 'Geen resultaten gevonden' : '';
            return;
        }

        showResult(0);
    };

    input.addEventListener('input', updateSearch);
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && matchingPages.length > 0) {
            event.preventDefault();
            showResult(currentResult + 1);
        }
    });
    previousButton.addEventListener('click', () => showResult(currentResult - 1));
    nextButton.addEventListener('click', () => showResult(currentResult + 1));
    updateSearch();
};

// The PDF's bookmarks (the headings from Word) as a list; headings with subheadings can be expanded.
const renderPdfOutline = async (pdf, items) => {
    const list = document.createElement('ul');

    for (const { title, dest, items: children } of items) {
        const item = document.createElement('li');
        const row = document.createElement('div');
        const link = document.createElement('a');

        try {
            const target = typeof dest === 'string' ? await pdf.getDestination(dest) : dest;
            const pageNumber = (await pdf.getPageIndex(target[0])) + 1;
            const [, bottom, , top] = (await pdf.getPage(pageNumber)).view;

            link.href = `#pdf-page-${pageNumber}`;
            link.dataset.pdfPage = String(pageNumber);
            link.dataset.pdfY = target[1]?.name === 'XYZ' && target[3] !== null ? (top - target[3]) / (top - bottom) : '';
        } catch {
            // A bookmark without a destination in this document stays as plain text.
        }

        link.textContent = truncateTitle(title);
        link.title = title;
        link.className = 'min-w-0 flex-1 rounded-md px-2 py-1.5 text-sm text-zinc-700 hover:bg-zinc-200';
        row.className = 'flex items-start';
        row.append(link);
        item.append(row);
        list.append(item);

        if (children.length === 0) {
            row.insertAdjacentHTML('afterbegin', '<span class="size-7 shrink-0"></span>');
            continue;
        }

        const sublist = await renderPdfOutline(pdf, children);
        const button = document.createElement('button');

        sublist.className = 'ms-3 border-s border-zinc-200 ps-1';
        sublist.hidden = true;
        button.type = 'button';
        button.textContent = '▸';
        button.className = 'size-7 shrink-0 rounded-md text-zinc-500 hover:bg-zinc-200 aria-expanded:rotate-90';
        button.setAttribute('aria-expanded', 'false');
        button.setAttribute('aria-label', `Subkoppen van ${title}`);
        button.addEventListener('click', () => {
            sublist.hidden = !sublist.hidden;
            button.setAttribute('aria-expanded', String(!sublist.hidden));
        });
        row.prepend(button);
        item.append(sublist);
    }

    return list;
};

const initializePdfViewers = async () => {
    const viewers = [...document.querySelectorAll('[data-pdf-viewer]')]
        .filter((viewer) => !viewer.dataset.initialized);

    if (viewers.length === 0) {
        return;
    }

    viewers.forEach((viewer) => {
        viewer.dataset.initialized = 'true';
        viewer.closest('[data-restrict-pdf-interaction]')
            ?.addEventListener('contextmenu', (event) => event.preventDefault());
    });

    try {
        const [pdfjs, worker] = await Promise.all([
            import('pdfjs-dist'),
            import('pdfjs-dist/build/pdf.worker.min.mjs?url'),
        ]);

        pdfjs.GlobalWorkerOptions.workerSrc = worker.default;
        await Promise.all(viewers.map((viewer) => renderPdfViewer(viewer, pdfjs)));
    } catch (error) {
        console.error('Failed to initialize PDF.js.', error);
        viewers.forEach((viewer) => {
            viewer.querySelector('[data-pdf-error]')?.classList.remove('hidden');
        });
    }
};

const initializePdfCovers = async () => {
    const covers = [...document.querySelectorAll('[data-pdf-cover]')]
        .filter((canvas) => !canvas.dataset.initialized);

    if (covers.length === 0) {
        return;
    }

    covers.forEach((canvas) => {
        canvas.dataset.initialized = 'true';
    });

    try {
        const [pdfjs, worker] = await Promise.all([
            import('pdfjs-dist'),
            import('pdfjs-dist/build/pdf.worker.min.mjs?url'),
        ]);

        pdfjs.GlobalWorkerOptions.workerSrc = worker.default;

        for (const canvas of covers) {
            const loadingTask = pdfjs.getDocument({ url: canvas.dataset.pdfCover, disableAutoFetch: true, disableStream: true });
            const pdf = await loadingTask.promise;

            try {
                const page = await pdf.getPage(1);
                const baseViewport = page.getViewport({ scale: 1 });
                const viewport = page.getViewport({
                    scale: Math.min(1, 600 / baseViewport.width),
                });
                const context = canvas.getContext('2d');

                if (!context) {
                    throw new Error('Canvas rendering is unavailable.');
                }

                canvas.width = Math.ceil(viewport.width);
                canvas.height = Math.ceil(viewport.height);
                await page.render({
                    canvas,
                    canvasContext: context,
                    viewport,
                    background: 'rgb(255, 255, 255)',
                }).promise;

                canvas.classList.remove('hidden', 'invisible');
                canvas.parentElement.querySelector('[data-pdf-cover-placeholder]')?.classList.add('hidden');
                canvas.parentElement.querySelector('[data-pdf-cover-fallback]')?.remove();
            } catch (error) {
                console.error(`Failed to render PDF cover from ${canvas.dataset.pdfCover}.`, error);
            } finally {
                await loadingTask.destroy();
            }
        }
    } catch (error) {
        console.error('Failed to render PDF cover.', error);
    }
};

document.addEventListener('click', (event) => {
    const link = event.target instanceof Element
        ? event.target.closest('[data-pdf-page]')
        : null;

    if (!link) {
        return;
    }

    const viewer = link.closest('section')?.querySelector('[data-pdf-viewer]');
    const page = document.getElementById(`pdf-page-${link.dataset.pdfPage}`);

    if (!viewer || !page || !viewer.contains(page)) {
        return;
    }

    event.preventDefault();
    history.replaceState(null, '', link.getAttribute('href'));
    viewer.scrollTo({ top: page.offsetTop + (Number(link.dataset.pdfY) || 0) * page.offsetHeight, behavior: 'smooth' });
});

// Live preview on the watermark settings page: a blank page with a few grey text lines and the watermark.
const drawWatermarkPreview = () => {
    const canvas = document.querySelector('[data-watermark-preview]');
    const form = canvas?.closest('[data-watermark-form]');
    const context = canvas?.getContext('2d');

    if (!context) {
        return;
    }

    const settings = {};
    form.querySelectorAll('[data-watermark-setting]').forEach((input) => {
        const field = input.dataset.watermarkSetting;
        const label = form.querySelector(`[data-watermark-value="${field}"]`);
        settings[field] = Number(input.value);

        if (field === 'color') {
            label.textContent = settings.color > 0 ? 'Kleur' : 'Grijs';
            label.style.setProperty('--swatch', watermarkColor(settings.color));
        } else {
            label.textContent = `${input.value}${input.dataset.unit}`;
        }
    });

    context.fillStyle = '#fff';
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.fillStyle = '#d4d4d8';
    for (let y = 120; y < canvas.height - 100; y += 48) {
        context.fillRect(100, y, (y / 48) % 5 === 0 ? 500 : 800, 18);
    }

    const time = new Intl.DateTimeFormat('nl-NL', { dateStyle: 'short', timeStyle: 'medium' }).format(new Date());
    addWatermarkToCanvas(canvas, canvas.dataset.watermarkName || 'Gebruiker', time, settings);
};

document.addEventListener('input', (event) => {
    if (event.target instanceof Element && event.target.matches('[data-watermark-setting]')) {
        drawWatermarkPreview();
    }
});

// "Standaard" puts every slider back to the default; the input event lets Livewire and the preview follow.
document.addEventListener('click', (event) => {
    const button = event.target instanceof Element ? event.target.closest('[data-watermark-reset]') : null;

    button?.closest('[data-watermark-form]').querySelectorAll('[data-watermark-setting]').forEach((input) => {
        input.value = input.dataset.default;
        input.dispatchEvent(new Event('input', { bubbles: true }));
    });
});
document.addEventListener('DOMContentLoaded', drawWatermarkPreview);
document.addEventListener('livewire:navigated', drawWatermarkPreview);

// "Pagina's" in the sidebar: a small preview of every page, drawn only when it scrolls into view.
const initializePdfThumbnails = (viewer, pages, watermarkDateTime) => {
    const container = viewer.closest('section')?.querySelector('[data-pdf-thumbnails]');

    if (!container) {
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (!entry.isIntersecting) {
                continue;
            }

            observer.unobserve(entry.target);
            const { page } = pages[Number(entry.target.dataset.pageIndex)];
            const canvas = entry.target.querySelector('canvas');
            const viewport = page.getViewport({ scale: (canvas.clientWidth * (window.devicePixelRatio || 1)) / page.view[2] });

            canvas.width = Math.floor(viewport.width);
            canvas.height = Math.floor(viewport.height);
            page.render({ canvas, canvasContext: canvas.getContext('2d'), viewport, background: 'rgb(255, 255, 255)' }).promise
                .then(() => addWatermarkToCanvas(canvas, viewer.dataset.watermarkName || 'Gebruiker', watermarkDateTime, JSON.parse(viewer.dataset.watermarkSettings || '{}')))
                .catch((error) => console.warn('Could not draw the page preview.', error));
        }
    }, { root: container.closest('aside'), rootMargin: '200px 0px' });

    container.replaceChildren(...pages.map(({ page, pageNumber }, index) => {
        const link = document.createElement('a');
        const canvas = document.createElement('canvas');
        const label = document.createElement('span');

        link.href = `#pdf-page-${pageNumber}`;
        link.dataset.pdfPage = String(pageNumber);
        link.dataset.pageIndex = String(index);
        link.className = 'flex flex-col items-center gap-1 rounded-md p-1 text-xs text-zinc-700 hover:bg-zinc-200';
        canvas.className = 'w-full border border-zinc-300 bg-white shadow-sm';
        canvas.style.aspectRatio = `${page.view[2]} / ${page.view[3]}`;
        canvas.setAttribute('aria-hidden', 'true');
        label.textContent = String(pageNumber);
        link.append(canvas, label);
        observer.observe(link);

        return link;
    }));
};

// Switch the sidebar between chapters and page previews.
document.addEventListener('click', (event) => {
    const button = event.target instanceof Element ? event.target.closest('[data-pdf-nav-mode]') : null;
    const aside = button?.closest('aside');

    if (!aside) {
        return;
    }

    const showThumbnails = button.dataset.pdfNavMode === 'thumbnails';
    aside.querySelector('[data-pdf-pages]').hidden = showThumbnails;
    aside.querySelector('[data-pdf-thumbnails]').hidden = !showThumbnails;
    aside.querySelectorAll('[data-pdf-nav-mode]').forEach((modeButton) => {
        modeButton.setAttribute('aria-pressed', String(modeButton === button));
    });
});

// Add and remove rows for the tabs on the PDF edit page.
document.addEventListener('click', (event) => {
    const button = event.target instanceof Element
        ? event.target.closest('[data-pdf-tab-add], [data-pdf-tab-remove]')
        : null;

    if (button?.matches('[data-pdf-tab-remove]')) {
        button.closest('[data-pdf-tab]')?.remove();
    } else if (button) {
        const template = document.querySelector('[data-pdf-tab-template]');
        template.insertAdjacentHTML('beforebegin', template.innerHTML.replaceAll('__index__', String(Date.now())));
    }
});

document.addEventListener('DOMContentLoaded', initializePdfViewers);
document.addEventListener('livewire:navigated', initializePdfViewers);
document.addEventListener('DOMContentLoaded', initializePdfUpload);
document.addEventListener('livewire:navigated', initializePdfUpload);
document.addEventListener('DOMContentLoaded', initializePdfCovers);
document.addEventListener('livewire:navigated', initializePdfCovers);