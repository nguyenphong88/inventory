(() => {
    const script = document.currentScript;
    const fallbackDecoderUrl = script?.dataset.zxingUrl || '';
    const i18n = {
        close: 'Đóng máy quét',
        zoom: 'Mức zoom camera',
        refocus: 'Lấy nét lại',
        hint: 'Giữ mã trong khung, cách camera khoảng 8–15 cm.',
        stop: 'Dừng quét',
        title: 'Quét QR / barcode',
        code_received: 'Đã nhận mã, giữ camera ổn định để xác nhận.',
        duplicate: 'Mã này đã có trong danh sách.',
        unreadable_code: 'Không thể nhận mã vừa quét.',
        accepted_code: 'Đã nhận mã. Có thể quét mã tiếp theo.',
        process_failed: 'Không thể xử lý mã vừa quét.',
        opening_camera: 'Đang mở camera…',
        https_required: 'Camera chỉ hoạt động trên HTTPS hoặc localhost.',
        unsupported: 'Trình duyệt này không hỗ trợ truy cập camera.',
        zoom_unsupported: 'Camera không hỗ trợ zoom; đưa mã lại gần và giữ máy ổn định.',
        center_code: 'Đưa mã vào khung quét ở giữa camera.',
        permission_denied: 'Bạn chưa cấp quyền sử dụng camera.',
        not_found: 'Không tìm thấy camera phù hợp trên thiết bị.',
        open_failed: 'Không thể mở máy quét. Bạn vẫn có thể nhập mã bằng tay.',
        zoom_apply_failed: 'Camera không thể áp dụng mức zoom này.',
        focus_default: 'Camera đang sử dụng chế độ lấy nét mặc định.',
        refocus_requested: 'Đã yêu cầu camera lấy nét lại.',
        refocus_unsupported: 'Camera không thể lấy nét lại thủ công; giữ thiết bị ổn định.',
        ...(window.inventoryScannerI18n || {}),
    };
    let fallbackDecoderPromise = null;
    const preferredNativeFormats = [
        'qr_code',
        'data_matrix',
        'aztec',
        'code_128',
        'code_39',
        'code_93',
        'codabar',
        'ean_13',
        'ean_8',
        'itf',
        'pdf417',
        'upc_a',
        'upc_e',
    ];

    const loadFallbackDecoder = () => {
        if (typeof window.ZXingBrowser?.BrowserMultiFormatReader === 'function') {
            return Promise.resolve();
        }
        if (!fallbackDecoderUrl) {
            return Promise.reject(new Error('missing_decoder'));
        }
        fallbackDecoderPromise ||= new Promise((resolve, reject) => {
            const decoderScript = document.createElement('script');
            decoderScript.src = fallbackDecoderUrl;
            decoderScript.async = true;
            decoderScript.onload = () => {
                if (typeof window.ZXingBrowser?.BrowserMultiFormatReader === 'function') resolve();
                else reject(new Error('invalid_decoder'));
            };
            decoderScript.onerror = () => reject(new Error('decoder_load_failed'));
            document.head.append(decoderScript);
        });
        return fallbackDecoderPromise;
    };

    const createNativeDetector = async () => {
        if (typeof window.BarcodeDetector !== 'function') return null;
        try {
            const supported = typeof window.BarcodeDetector.getSupportedFormats === 'function'
                ? await window.BarcodeDetector.getSupportedFormats()
                : [];
            const formats = preferredNativeFormats.filter(format => supported.includes(format));
            return formats.length
                ? new window.BarcodeDetector({formats})
                : new window.BarcodeDetector();
        } catch (_) {
            try {
                return new window.BarcodeDetector();
            } catch (_) {
                return null;
            }
        }
    };

    const createCameraIcon = () => {
        const namespace = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(namespace, 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('aria-hidden', 'true');
        const path = document.createElementNS(namespace, 'path');
        path.setAttribute('d', 'M8.3 6.5 9.6 4h4.8l1.3 2.5H19a2 2 0 0 1 2 2v8.8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8.5a2 2 0 0 1 2-2h3.3ZM12 9a3.6 3.6 0 1 0 0 7.2A3.6 3.6 0 0 0 12 9Z');
        svg.append(path);
        return svg;
    };

    const playSuccessTone = audioContext => {
        if (!audioContext) return;
        try {
            const now = audioContext.currentTime;
            const oscillator = audioContext.createOscillator();
            const gain = audioContext.createGain();
            oscillator.frequency.setValueAtTime(920, now);
            gain.gain.setValueAtTime(0.0001, now);
            gain.gain.exponentialRampToValueAtTime(0.08, now + 0.01);
            gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.11);
            oscillator.connect(gain).connect(audioContext.destination);
            oscillator.start(now);
            oscillator.stop(now + 0.12);
        } catch (_) {}
    };

    const buildDialog = title => {
        const dialog = document.createElement('dialog');
        dialog.className = 'mobile-code-scanner-dialog';
        dialog.setAttribute('aria-label', title);

        const header = document.createElement('div');
        header.className = 'mobile-code-scanner-header';
        const heading = document.createElement('strong');
        heading.textContent = title;
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'mobile-code-scanner-close';
        close.setAttribute('aria-label', i18n.close);
        close.textContent = '×';
        header.append(heading, close);

        const frame = document.createElement('div');
        frame.className = 'mobile-code-scanner-frame';
        const video = document.createElement('video');
        video.playsInline = true;
        video.muted = true;
        video.setAttribute('autoplay', '');
        const guide = document.createElement('span');
        guide.className = 'mobile-code-scanner-guide';
        guide.setAttribute('aria-hidden', 'true');
        frame.append(video, guide);

        const cameraControls = document.createElement('div');
        cameraControls.className = 'mobile-code-scanner-controls';
        const zoomLabel = document.createElement('label');
        zoomLabel.className = 'mobile-code-scanner-zoom';
        zoomLabel.hidden = true;
        const zoomText = document.createElement('span');
        zoomText.textContent = i18n.zoom;
        const zoom = document.createElement('input');
        zoom.type = 'range';
        zoom.setAttribute('aria-label', i18n.zoom);
        const zoomValue = document.createElement('output');
        zoomLabel.append(zoomText, zoom, zoomValue);
        const refocus = document.createElement('button');
        refocus.type = 'button';
        refocus.className = 'mobile-code-scanner-refocus';
        refocus.textContent = i18n.refocus;
        refocus.hidden = true;
        const cameraHint = document.createElement('small');
        cameraHint.className = 'mobile-code-scanner-hint';
        cameraHint.textContent = i18n.hint;
        cameraControls.append(zoomLabel, refocus, cameraHint);

        const status = document.createElement('p');
        status.className = 'mobile-code-scanner-status';
        status.setAttribute('role', 'status');
        status.setAttribute('aria-live', 'polite');

        const stop = document.createElement('button');
        stop.type = 'button';
        stop.className = 'mobile-code-scanner-stop';
        stop.textContent = i18n.stop;

        dialog.append(header, frame, cameraControls, status, stop);
        document.body.append(dialog);
        return {dialog, close, stop, status, video, zoomLabel, zoom, zoomValue, refocus, cameraHint};
    };

    const attach = ({trigger, input, onScan, title = i18n.title}) => {
        if (!trigger || !input || typeof onScan !== 'function') return null;

        const ui = buildDialog(title);
        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d', {willReadFrequently: true});
        let stream = null;
        let scanTimer = null;
        let generation = 0;
        let audioContext = null;
        let scanAttempt = 0;
        let detectedCandidate = '';
        let detectedCandidateAt = 0;
        let detectedCandidateHits = 0;
        let lastProcessedValue = '';
        let lastProcessedAt = 0;
        let activeVideoTrack = null;
        let zoomTimer = null;

        const setStatus = (message, state = '') => {
            ui.status.textContent = message;
            ui.status.classList.toggle('is-success', state === 'success');
            ui.status.classList.toggle('is-error', state === 'error');
        };

        const closeDialog = () => {
            if (ui.dialog.open) ui.dialog.close();
        };
        const stop = ({close = false} = {}) => {
            generation += 1;
            clearTimeout(scanTimer);
            scanTimer = null;
            clearTimeout(zoomTimer);
            zoomTimer = null;
            scanAttempt = 0;
            detectedCandidate = '';
            detectedCandidateAt = 0;
            detectedCandidateHits = 0;
            lastProcessedValue = '';
            lastProcessedAt = 0;
            activeVideoTrack = null;
            stream?.getTracks().forEach(track => track.stop());
            stream = null;
            ui.video.pause();
            ui.video.srcObject = null;
            trigger.disabled = false;
            if (close) closeDialog();
        };
        const capturedFrame = mode => {
            if (!context || ui.video.readyState < 2 || !ui.video.videoWidth || !ui.video.videoHeight) return null;
            const squareSize = Math.max(1, Math.round(Math.min(ui.video.videoWidth, ui.video.videoHeight) * 0.72));
            const sourceWidth = mode === 'square' ? squareSize : Math.max(1, Math.round(ui.video.videoWidth * 0.86));
            const sourceHeight = mode === 'square' ? squareSize : Math.max(1, Math.round(ui.video.videoHeight * 0.34));
            const sourceX = Math.round((ui.video.videoWidth - sourceWidth) / 2);
            const sourceY = Math.round((ui.video.videoHeight - sourceHeight) / 2);
            const targetWidth = Math.min(1280, sourceWidth);
            const targetHeight = Math.max(1, Math.round(sourceHeight * targetWidth / sourceWidth));
            if (canvas.width !== targetWidth) canvas.width = targetWidth;
            if (canvas.height !== targetHeight) canvas.height = targetHeight;
            context.drawImage(ui.video, sourceX, sourceY, sourceWidth, sourceHeight, 0, 0, targetWidth, targetHeight);
            return canvas;
        };
        const resetCandidate = () => {
            detectedCandidate = '';
            detectedCandidateAt = 0;
            detectedCandidateHits = 0;
        };
        const finish = async value => {
            const scanned = String(value ?? '');
            if (!scanned.trim()) return false;
            const now = performance.now();
            if (scanned === lastProcessedValue && now - lastProcessedAt < 1600) return false;
            if (scanned !== detectedCandidate || now - detectedCandidateAt > 1400) {
                detectedCandidate = scanned;
                detectedCandidateAt = now;
                detectedCandidateHits = 1;
                setStatus(i18n.code_received);
                return false;
            }
            detectedCandidateAt = now;
            detectedCandidateHits += 1;
            if (detectedCandidateHits < 2) return false;

            lastProcessedValue = scanned;
            lastProcessedAt = now;
            resetCandidate();

            try {
                const result = await onScan(scanned);
                const outcome = result && typeof result === 'object' ? result : {};
                const duplicate = result === false || outcome.duplicate === true || outcome.status === 'duplicate';
                const accepted = !duplicate && outcome.accepted !== false && outcome.error !== true && outcome.status !== 'error';
                const keepOpen = outcome.keepOpen !== false;
                if (!accepted) {
                    setStatus(outcome.message || (duplicate ? i18n.duplicate : i18n.unreadable_code), 'error');
                    if (!keepOpen) stop({close: true});
                    return true;
                }
                setStatus(outcome.message || i18n.accepted_code, 'success');
                playSuccessTone(audioContext);
                if (!keepOpen) stop({close: true});
            } catch (_) {
                setStatus(i18n.process_failed, 'error');
            }
            return true;
        };
        const schedule = (decode, requestGeneration) => {
            if (!stream || requestGeneration !== generation) return;
            scanTimer = setTimeout(() => scanFrame(decode, requestGeneration), 180);
        };
        const scanFrame = async (decode, requestGeneration) => {
            if (!stream || requestGeneration !== generation) return;
            try {
                const frame = capturedFrame(scanAttempt++ % 2 ? 'square' : 'wide');
                if (frame) await finish(await decode(frame));
            } catch (_) {}
            schedule(decode, requestGeneration);
        };
        const open = async () => {
            stop();
            const requestGeneration = generation;
            trigger.disabled = true;
            setStatus(i18n.opening_camera);
            ui.zoomLabel.hidden = true;
            ui.refocus.hidden = true;
            ui.cameraHint.textContent = i18n.hint;
            if (typeof ui.dialog.showModal === 'function') ui.dialog.showModal();
            else ui.dialog.setAttribute('open', '');

            if (!window.isSecureContext) {
                setStatus(i18n.https_required, 'error');
                trigger.disabled = false;
                return;
            }
            if (!navigator.mediaDevices?.getUserMedia) {
                setStatus(i18n.unsupported, 'error');
                trigger.disabled = false;
                return;
            }

            try {
                const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                audioContext ||= AudioContextClass ? new AudioContextClass() : null;
                await audioContext?.resume?.();
            } catch (_) {
                audioContext = null;
            }

            try {
                const detector = await createNativeDetector();
                if (!detector) await loadFallbackDecoder();
                let fallbackReader = detector ? null : new window.ZXingBrowser.BrowserMultiFormatReader();
                let nativeMisses = 0;
                const decodeWithFallback = async frame => {
                    if (!fallbackReader) {
                        await loadFallbackDecoder();
                        fallbackReader = new window.ZXingBrowser.BrowserMultiFormatReader();
                    }
                    return fallbackReader.decodeFromCanvas(frame)?.getText?.() || '';
                };
                const decode = async frame => {
                    if (detector) {
                        try {
                            const results = await detector.detect(frame);
                            const rawValue = results[0]?.rawValue || '';
                            if (rawValue) {
                                nativeMisses = 0;
                                return rawValue;
                            }
                            nativeMisses += 1;
                        } catch (_) {
                            nativeMisses = 6;
                        }
                        if (nativeMisses < 6) return '';
                    }
                    return decodeWithFallback(frame);
                };

                const requestedStream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode: {ideal: 'environment'},
                        width: {ideal: 1920},
                        height: {ideal: 1080},
                    },
                    audio: false,
                });
                if (requestGeneration !== generation || !ui.dialog.open) {
                    requestedStream.getTracks().forEach(track => track.stop());
                    return;
                }
                stream = requestedStream;
                const videoTrack = stream.getVideoTracks()[0];
                activeVideoTrack = videoTrack;
                let capabilities = {};
                try {
                    capabilities = videoTrack?.getCapabilities?.() || {};
                } catch (_) {}
                if (Array.isArray(capabilities?.focusMode) && capabilities.focusMode.includes('continuous')) {
                    await videoTrack.applyConstraints({advanced: [{focusMode: 'continuous'}]}).catch(() => {});
                }
                const zoomCapability = capabilities?.zoom;
                if (Number.isFinite(zoomCapability?.min) && Number.isFinite(zoomCapability?.max) && zoomCapability.max > zoomCapability.min) {
                    let settings = {};
                    try {
                        settings = videoTrack.getSettings?.() || {};
                    } catch (_) {}
                    const zoomValue = Number.isFinite(settings.zoom) ? settings.zoom : zoomCapability.min;
                    ui.zoom.min = String(zoomCapability.min);
                    ui.zoom.max = String(zoomCapability.max);
                    ui.zoom.step = String(zoomCapability.step || 0.1);
                    ui.zoom.value = String(Math.min(zoomCapability.max, Math.max(zoomCapability.min, zoomValue)));
                    ui.zoomValue.value = `${Number(ui.zoom.value).toFixed(1)}×`;
                    ui.zoomLabel.hidden = false;
                } else {
                    ui.cameraHint.textContent = i18n.zoom_unsupported;
                }
                const focusModes = Array.isArray(capabilities?.focusMode) ? capabilities.focusMode : [];
                ui.refocus.hidden = !focusModes.some(mode => mode === 'single-shot' || mode === 'continuous');
                ui.video.srcObject = stream;
                await ui.video.play();
                if (requestGeneration !== generation || !ui.dialog.open) {
                    requestedStream.getTracks().forEach(track => track.stop());
                    return;
                }
                setStatus(i18n.center_code);
                scanFrame(decode, requestGeneration);
            } catch (error) {
                if (requestGeneration !== generation) return;
                stop();
                setStatus(error?.name === 'NotAllowedError'
                    ? i18n.permission_denied
                    : error?.name === 'NotFoundError'
                        ? i18n.not_found
                        : i18n.open_failed, 'error');
            }
        };

        trigger.replaceChildren(createCameraIcon());
        trigger.addEventListener('click', open);
        ui.zoom.addEventListener('input', () => {
            ui.zoomValue.value = `${Number(ui.zoom.value).toFixed(1)}×`;
            clearTimeout(zoomTimer);
            zoomTimer = setTimeout(() => {
                if (!activeVideoTrack) return;
                activeVideoTrack.applyConstraints({advanced: [{zoom: Number(ui.zoom.value)}]})
                    .catch(() => setStatus(i18n.zoom_apply_failed, 'error'));
            }, 80);
        });
        ui.refocus.addEventListener('click', async () => {
            if (!activeVideoTrack) return;
            let capabilities = {};
            try {
                capabilities = activeVideoTrack.getCapabilities?.() || {};
            } catch (_) {}
            const modes = Array.isArray(capabilities.focusMode) ? capabilities.focusMode : [];
            const mode = modes.includes('single-shot') ? 'single-shot' : modes.includes('continuous') ? 'continuous' : null;
            if (!mode) {
                setStatus(i18n.focus_default, 'error');
                return;
            }
            try {
                await activeVideoTrack.applyConstraints({advanced: [{focusMode: mode}]});
                setStatus(i18n.refocus_requested);
            } catch (_) {
                setStatus(i18n.refocus_unsupported, 'error');
            }
        });
        ui.close.addEventListener('click', () => stop({close: true}));
        ui.stop.addEventListener('click', () => stop({close: true}));
        ui.dialog.addEventListener('cancel', event => {
            event.preventDefault();
            stop({close: true});
        });
        ui.dialog.addEventListener('close', () => stop());
        window.addEventListener('pagehide', () => stop());
        document.addEventListener('visibilitychange', () => {
            if (document.hidden && stream) stop({close: true});
        });

        return {open, stop};
    };

    window.InventoryMobileCodeScanner = {attach, loadFallbackDecoder};
})();
