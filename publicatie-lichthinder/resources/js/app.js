const addWatermarkToCanvas = (canvas, name, timeString) => {
    const context = canvas.getContext('2d');

    if (!context) {
        return;
    }

    const text = `${name} · ${timeString}`;
    const fontSize = Math.max(12, canvas.width / 60);

    context.save();
    context.font = `700 ${fontSize}px sans-serif`;
    context.textAlign = 'center';
    context.textBaseline = 'middle';
    context.globalAlpha = 0.24;

    context.lineWidth = Math.max(2, fontSize * 0.12);
    context.lineJoin = 'round';
    context.strokeStyle = '#fff';
    context.fillStyle = '#333';

    const stepX = context.measureText(text).width + fontSize * 5;
    const stepY = fontSize * 9;
    const patternWidth = canvas.width + canvas.height;
    const patternHeight = canvas.width + canvas.height;

    context.translate(canvas.width / 2, canvas.height / 2);
    context.rotate(-Math.PI / 6);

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

        return { pageCount: pdf.numPages, thumbnail };
    } finally {
        await loadingTask.destroy();
    }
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
    const pageNamesContainer = form.querySelector('[data-page-names-container]');
    const pageNamesList = pageNamesContainer.querySelector('[data-page-names]');
    const savedPageNames = JSON.parse(pageNamesContainer.dataset.initialPageNames || '{}');
    const existingPdfUrl = pageNamesContainer.dataset.existingPdfUrl;
    let initialPageNames = savedPageNames && typeof savedPageNames === 'object' ? savedPageNames : {};
    let pdfProcessingPromise = Promise.resolve(false);
    let selectedFile = null;

    const renderPageNames = (pageCount, pageNames) => {
        pageNamesList.replaceChildren();

        for (let pageNumber = 1; pageNumber <= pageCount; pageNumber++) {
            const fieldId = `page-name-${pageNumber}`;
            const field = document.createElement('div');
            const label = document.createElement('label');
            const input = document.createElement('input');

            field.className = 'flex flex-col gap-1';
            label.htmlFor = fieldId;
            label.className = 'text-sm text-zinc-700';
            label.textContent = `Pagina ${pageNumber}`;
            input.id = fieldId;
            input.name = `page_names[${pageNumber}]`;
            input.type = 'text';
            input.maxLength = 255;
            input.value = pageNames[String(pageNumber)] ?? '';
            input.placeholder = `Pagina ${pageNumber}`;
            input.className = 'w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-zinc-900 shadow-sm focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/30';
            field.append(label, input);
            pageNamesList.append(field);
        }
    };

    if (existingPdfUrl) {
        status.textContent = status.dataset.loadingMessage;
        pdfProcessingPromise = Promise.all([
            import('pdfjs-dist'),
            import('pdfjs-dist/build/pdf.worker.min.mjs?url'),
        ]).then(async ([pdfjs, worker]) => {
            pdfjs.GlobalWorkerOptions.workerSrc = worker.default;
            const loadingTask = pdfjs.getDocument({ url: existingPdfUrl });
            const pdf = await loadingTask.promise;

            try {
                if (!selectedFile) {
                    renderPageNames(pdf.numPages, initialPageNames);
                    initialPageNames = {};
                    status.textContent = status.dataset.existingReadyMessage;
                }

                return true;
            } finally {
                await loadingTask.destroy();
            }
        }).catch((error) => {
            console.warn('Could not read the existing PDF page names.', error);
            if (!selectedFile) {
                status.textContent = status.dataset.previewErrorMessage;
            }

            return false;
        });
    }

    pdfInput.addEventListener('change', () => {
        selectedFile = pdfInput.files[0] ?? null;
        const file = selectedFile;
        thumbnailInput.value = '';
        pageNamesList.replaceChildren();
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

            const { pageCount, thumbnail } = await inspectPdfFile(file, pdfjs, coverInput.files.length === 0);

            if (pdfInput.files[0] !== file) {
                return false;
            }

            renderPageNames(pageCount, initialPageNames);
            initialPageNames = {};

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
            console.warn('Could not read the PDF for page names and cover preview.', error);
            if (pdfInput.files[0] === file) {
                status.textContent = status.dataset.previewErrorMessage;
            }

            return false;
        });
    });

    coverInput.addEventListener('change', async () => {
        if (coverInput.files.length > 0) {
            thumbnailInput.value = '';
            if (selectedFile && await pdfProcessingPromise) {
                status.textContent = status.dataset.coverReadyMessage;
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

        if (!pdfUrl) {
            throw new Error('The PDF URL is missing.');
        }

        const pdf = await pdfjs.getDocument({ url: pdfUrl }).promise;
        const errorMessage = viewer.querySelector('[data-pdf-error]');
        const pageLinks = viewer.closest('section')?.querySelector('[data-pdf-pages]');
        const pageNames = pageLinks ? JSON.parse(pageLinks.dataset.pageNames || '{}') : {};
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
            pageContainer.className = 'relative z-10 mx-auto mb-4 flex w-fit max-w-[calc(100%-2rem)] justify-center overflow-hidden bg-white shadow-sm';
            canvas.className = 'block h-auto max-w-full';
            pageContainer.append(canvas);
            fragment.append(pageContainer);
            pages.push({ pageNumber, canvas });

            if (pageLinks) {
                pageLink.href = `#pdf-page-${pageNumber}`;
                pageLink.dataset.pdfPage = String(pageNumber);
                pageLink.className = 'w-full rounded-md px-3 py-2 text-left text-sm text-zinc-700 hover:bg-zinc-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent';
                pageLink.textContent = pageNames[String(pageNumber)]?.trim()
                    || pageLinks.dataset.pageLabel.replace('__page__', pageNumber);
                pageLinks.append(pageLink);
            }
        }

        viewer.insertBefore(fragment, errorMessage);

        for (const { pageNumber, canvas } of pages) {
            const page = await pdf.getPage(pageNumber);
            const baseViewport = page.getViewport({ scale: 1 });
            const maxWidth = Math.min(viewer.clientWidth - 32, 1000);
            const scale = maxWidth / baseViewport.width;
            const outputScale = window.devicePixelRatio || 1;
            const viewport = page.getViewport({ scale: scale * outputScale });
            const context = canvas.getContext('2d');

            canvas.width = Math.floor(viewport.width);
            canvas.height = Math.floor(viewport.height);
            canvas.style.width = `${Math.floor(baseViewport.width * scale)}px`;
            canvas.style.height = `${Math.floor(baseViewport.height * scale)}px`;

            await page.render({
                canvas,
                canvasContext: context,
                viewport,
                background: 'rgb(255, 255, 255)',
            }).promise;

            addWatermarkToCanvas(canvas, viewer.dataset.watermarkName || 'Gebruiker', watermarkDateTime);
        }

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
            const loadingTask = pdfjs.getDocument({ url: canvas.dataset.pdfCover });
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
    viewer.scrollTo({ top: page.offsetTop, behavior: 'smooth' });
});

document.addEventListener('DOMContentLoaded', initializePdfViewers);
document.addEventListener('livewire:navigated', initializePdfViewers);
document.addEventListener('DOMContentLoaded', initializePdfUpload);
document.addEventListener('livewire:navigated', initializePdfUpload);
document.addEventListener('DOMContentLoaded', initializePdfCovers);
document.addEventListener('livewire:navigated', initializePdfCovers);