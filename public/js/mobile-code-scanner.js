(() => {
    const script = document.currentScript;
    const fallbackDecoderUrl = script?.dataset.zxingUrl || '';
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
        close.setAttribute('aria-label', 'Đóng máy quét');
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

        const status = document.createElement('p');
        status.className = 'mobile-code-scanner-status';
        status.setAttribute('role', 'status');
        status.setAttribute('aria-live', 'polite');

        const stop = document.createElement('button');
        stop.type = 'button';
        stop.className = 'mobile-code-scanner-stop';
        stop.textContent = 'Dừng quét';

        dialog.append(header, frame, status, stop);
        document.body.append(dialog);
        return {dialog, close, stop, status, video};
    };

    const attach = ({trigger, input, onScan, title = 'Quét QR / barcode'}) => {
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

        const closeDialog = () => {
            if (ui.dialog.open) ui.dialog.close();
        };
        const stop = ({close = false} = {}) => {
            generation += 1;
            clearTimeout(scanTimer);
            scanTimer = null;
            scanAttempt = 0;
            detectedCandidate = '';
            detectedCandidateAt = 0;
            detectedCandidateHits = 0;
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
        const finish = value => {
            const scanned = String(value ?? '');
            if (!scanned.trim()) return false;
            const now = performance.now();
            if (scanned !== detectedCandidate || now - detectedCandidateAt > 1400) {
                detectedCandidate = scanned;
                detectedCandidateAt = now;
                detectedCandidateHits = 1;
                ui.status.textContent = 'Đã nhận mã, giữ camera ổn định để xác nhận.';
                return false;
            }
            detectedCandidateAt = now;
            detectedCandidateHits += 1;
            if (detectedCandidateHits < 2) return false;
            stop({close: true});
            playSuccessTone(audioContext);
            onScan(scanned);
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
                if (frame && finish(await decode(frame))) return;
            } catch (_) {}
            schedule(decode, requestGeneration);
        };
        const open = async () => {
            stop();
            const requestGeneration = generation;
            trigger.disabled = true;
            ui.status.textContent = 'Đang mở camera…';
            if (typeof ui.dialog.showModal === 'function') ui.dialog.showModal();
            else ui.dialog.setAttribute('open', '');

            if (!window.isSecureContext) {
                ui.status.textContent = 'Camera chỉ hoạt động trên HTTPS hoặc localhost.';
                trigger.disabled = false;
                return;
            }
            if (!navigator.mediaDevices?.getUserMedia) {
                ui.status.textContent = 'Trình duyệt này không hỗ trợ truy cập camera.';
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
                const capabilities = videoTrack?.getCapabilities?.();
                if (Array.isArray(capabilities?.focusMode) && capabilities.focusMode.includes('continuous')) {
                    await videoTrack.applyConstraints({advanced: [{focusMode: 'continuous'}]}).catch(() => {});
                }
                ui.video.srcObject = stream;
                await ui.video.play();
                if (requestGeneration !== generation || !ui.dialog.open) {
                    requestedStream.getTracks().forEach(track => track.stop());
                    return;
                }
                ui.status.textContent = 'Đưa mã vào khung quét ở giữa camera.';
                scanFrame(decode, requestGeneration);
            } catch (error) {
                if (requestGeneration !== generation) return;
                stop();
                ui.status.textContent = error?.name === 'NotAllowedError'
                    ? 'Bạn chưa cấp quyền sử dụng camera.'
                    : error?.name === 'NotFoundError'
                        ? 'Không tìm thấy camera phù hợp trên thiết bị.'
                        : 'Không thể mở máy quét. Bạn vẫn có thể nhập mã bằng tay.';
            }
        };

        trigger.replaceChildren(createCameraIcon());
        trigger.addEventListener('click', open);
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

    window.InventoryMobileCodeScanner = {attach};
})();
