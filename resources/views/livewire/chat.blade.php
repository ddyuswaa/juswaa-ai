{{-- Renders the chat interface view. --}}
<section class="flex h-full min-h-0 flex-col"
    x-data="{
        streaming: false,
        streamController: null,
        streamText: '',
        streamError: null,
        attachmentClientError: '',
        attachmentUploading: false,
        attachmentProgress: 0,
        attachmentDragActive: false,
        dragDepth: 0,
        voicePreparing: false,
        voiceRecording: false,
        voiceUploading: false,
        voiceClientError: '',
        voiceRecorder: null,
        voiceStream: null,
        voiceChunks: [],
        voiceChunkType: '',
        recordedVoice: null,
        recordingStartedAt: 0,
        recordingSeconds: 0,
        recordingTimer: null,
        cancelVoiceWhenReady: false,
        voiceModeActive: false,
        voiceModeState: '',
        voiceModeError: '',
        voiceRecognition: null,
        voiceModeLanguage: '',
        composerMenuOpen: false,
        artifactOpen: false,
        artifactKind: 'code',
        artifactTitle: '',
        artifactLanguage: '',
        artifactCode: '',
        artifactPreviewHtml: '',
        artifactTab: 'code',
        artifactCopied: false,
        dictating: false,
        dictationRecognition: null,
        dictationBaseText: '',
        autoScroll: true,
        showJumpToLatest: false,
        messagesObserver: null,
        streamUrl: '{{ route('chats.stream', $conversation) }}',
        init() {
            this.captureLivewireUploadFailures();
            this.initMessagesScroll();
        },
        initMessagesScroll() {
            this.$nextTick(() => {
                this.scrollMessagesToBottom();
                this.observeMessages();
            });
        },
        observeMessages() {
            this.messagesObserver?.disconnect();
            if (typeof ResizeObserver === 'undefined') { return; }

            this.messagesObserver = new ResizeObserver(() => {
                if (this.autoScroll) { this.scrollMessagesToBottom(); }
            });

            if (this.$refs.messagesContent) { this.messagesObserver.observe(this.$refs.messagesContent); }
            if (this.$refs.composer) { this.messagesObserver.observe(this.$refs.composer); }
        },
        handleMessagesScroll() {
            const el = this.$refs.messages;
            if (!el) { return; }

            this.autoScroll = el.scrollHeight - el.scrollTop - el.clientHeight < 80;
            this.showJumpToLatest = !this.autoScroll;
        },
        scrollMessagesToBottom() {
            const el = this.$refs.messages;
            if (el) { el.scrollTop = el.scrollHeight; }
        },
        scrollMessagesToBottomIfFollowing() {
            if (this.autoScroll) { this.scrollMessagesToBottom(); }
        },
        scrollMessagesToBottomSmooth() {
            this.autoScroll = true;
            this.showJumpToLatest = false;
            this.$nextTick(() => {
                const el = this.$refs.messages;
                if (!el) { return; }

                const behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
                el.scrollTo({ top: el.scrollHeight, behavior });
            });
        },
        captureLivewireUploadFailures() {
            if (window.__ddyuswaaUploadDiagnosticsInstalled) { return; }

            window.__ddyuswaaUploadDiagnosticsInstalled = true;
            const originalOpen = XMLHttpRequest.prototype.open;
            const originalSend = XMLHttpRequest.prototype.send;

            XMLHttpRequest.prototype.open = function(method, url, ...options) {
                this.__ddyuswaaUploadUrl = String(url);
                return originalOpen.call(this, method, url, ...options);
            };

            XMLHttpRequest.prototype.send = function(...body) {
                let isLivewireUpload = false;

                try {
                    isLivewireUpload = new URL(this.__ddyuswaaUploadUrl, window.location.href)
                        .pathname.endsWith('/livewire/upload-file');
                } catch (_) {
                    isLivewireUpload = false;
                }

                if (isLivewireUpload) {
                    this.addEventListener('loadend', () => {
                        window.__ddyuswaaLastUploadResponse = {
                            status: this.status,
                            body: this.responseText || '',
                        };
                    }, { once: true });
                }

                return originalSend.apply(this, body);
            };
        },
        normalizeAttachmentFile(file) {
            const allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'txt', 'md', 'csv', 'json'];
            const name = (file?.name || '').toLowerCase();
            const extension = name.includes('.') ? name.split('.').pop() : '';
            if (allowedExtensions.includes(extension)) { return file; }

            const mimeExtensions = {
                'image/jpeg': 'jpg',
                'image/png': 'png',
                'image/webp': 'webp',
                'application/pdf': 'pdf',
                'text/plain': 'txt',
                'text/markdown': 'md',
                'text/csv': 'csv',
                'application/json': 'json',
            };
            const mapped = mimeExtensions[file?.type];
            if (!mapped) { return file; }

            const base = (file.name || 'pasted-image').replace(/\.[^.]*$/, '') || 'pasted-image';
            return new File([file], `${base}.${mapped}`, { type: file.type });
        },
        validateAttachmentFile(file) {
            if (!file) { return 'Choose a file to attach.'; }

            const allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'txt', 'md', 'csv', 'json'];
            const name = (file.name || '').toLowerCase();
            const extension = name.includes('.') ? name.split('.').pop() : '';

            if (file.size === 0) { return 'This file is empty. Choose another file.'; }
            if (file.size > 5 * 1024 * 1024) { return 'This file is too large. The maximum size is 5 MB.'; }
            if (!allowedExtensions.includes(extension)) {
                return 'This file type is not supported. Choose a JPG, PNG, WEBP image, PDF, TXT, MD, CSV, or JSON file.';
            }

            return '';
        },
        attachFiles(inputFiles) {
            const incoming = Array.from(inputFiles || []);
            this.attachmentClientError = '';
            if (incoming.length === 0 || this.attachmentUploading) { return; }

            const existingCount = Array.isArray(this.$wire.attachments) ? this.$wire.attachments.length : 0;
            const accepted = [];
            let error = '';

            for (const inputFile of incoming) {
                const file = this.normalizeAttachmentFile(inputFile);
                if (!file) { continue; }

                const fileError = this.validateAttachmentFile(file);
                if (fileError) {
                    error = fileError;
                    continue;
                }

                if (existingCount + accepted.length >= 5) {
                    error = 'You can attach up to 5 files to one message.';
                    break;
                }

                accepted.push(file);
            }

            if (error) { this.attachmentClientError = error; }
            if (accepted.length === 0) { return; }

            this.attachmentUploading = true;
            this.attachmentProgress = 0;
            window.__ddyuswaaLastUploadResponse = null;

            this.$wire.uploadMultiple('attachments', accepted, () => {
                this.attachmentUploading = false;
                this.attachmentProgress = 100;
            }, () => {
                this.attachmentUploading = false;
                this.attachmentProgress = 0;
                this.attachmentClientError = this.uploadErrorMessage();
            }, (event) => {
                const progress = event?.detail?.progress ?? event?.progress ?? 0;
                this.attachmentProgress = Math.min(100, Math.max(0, Math.round(progress)));
            }, () => {
                this.attachmentUploading = false;
                this.attachmentProgress = 0;
            }, true);
        },
        uploadErrorMessage() {
            const response = window.__ddyuswaaLastUploadResponse;

            if (!response || response.status === 0) {
                return 'The upload failed. Check your connection and try again.';
            }

            if (response.status === 419 || response.status === 401) {
                return 'Your session expired during the upload. Refresh the page and attach the file again.';
            }

            if (response.status === 403) {
                return 'The upload link was rejected. Refresh the page and attach the file again.';
            }

            if (response.status === 413) {
                return 'This file is too large for the server. The maximum size is 5 MB.';
            }

            if (response.status === 429) {
                return 'Too many uploads right now. Wait a minute and try again.';
            }

            if (response.status === 422) {
                if (response.body.toLowerCase().includes('unable to create a temporary file')) {
                    return 'PHP could not create a temporary upload file. Restart the local PHP server and check that TEMP and TMP point to a writable folder.';
                }

                try {
                    const errors = JSON.parse(response.body)?.errors || {};
                    const first = Object.values(errors)[0];
                    const reason = Array.isArray(first) ? first[0] : first;

                    if (reason) {
                        return `The server rejected this file: ${reason}`;
                    }
                } catch (_) {
                    // Ignore and use the generic message below.
                }

                return 'The upload failed on the server. Check the file type and size (5 MB maximum), then try again.';
            }

            return `The upload failed (HTTP ${response.status}). Check your connection and try again.`;
        },
        handleAttachmentInput(event) {
            const files = Array.from(event.target.files || []);
            event.target.value = '';
            if (files.length > 0) { this.attachFiles(files); }
        },
        handleDrop(event) {
            this.attachmentDragActive = false;
            this.dragDepth = 0;
            const files = Array.from(event.dataTransfer?.files || []);
            if (files.length > 0) { this.attachFiles(files); }
        },
        handlePaste(event) {
            const items = Array.from(event.clipboardData?.items || []);
            const files = items
                .filter((item) => item.kind === 'file' && item.type.startsWith('image/'))
                .map((item) => item.getAsFile())
                .filter(Boolean);
            if (files.length === 0) { return; }

            event.preventDefault();
            this.attachFiles(files);
        },
        async startVoiceRecording() {
            this.voiceClientError = '';
            this.recordedVoice = null;
            this.cancelVoiceWhenReady = false;

            if (!navigator.mediaDevices?.getUserMedia || typeof MediaRecorder === 'undefined') {
                this.voiceClientError = 'Voice recording is not supported by this browser.';
                return;
            }

            this.voicePreparing = true;

            try {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });

                if (this.cancelVoiceWhenReady) {
                    stream.getTracks().forEach((track) => track.stop());
                    this.cancelVoiceWhenReady = false;
                    return;
                }

                this.voiceStream = stream;
                this.voiceChunks = [];
                this.voiceChunkType = '';
                this.recordingSeconds = 0;
                const mimeTypes = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg;codecs=opus', 'audio/ogg'];
                const mimeType = mimeTypes.find((type) => MediaRecorder.isTypeSupported(type));
                this.voiceRecorder = mimeType
                    ? new MediaRecorder(stream, { mimeType })
                    : new MediaRecorder(stream);

                this.voiceRecorder.addEventListener('dataavailable', (event) => {
                    if (event.data.size > 0) {
                        this.voiceChunks.push(event.data);
                        if (!this.voiceChunkType && event.data.type) {
                            this.voiceChunkType = event.data.type;
                        }
                    }
                });
                this.voiceRecorder.addEventListener('stop', () => {
                    this.voiceStream?.getTracks().forEach((track) => track.stop());
                    this.voiceStream = null;
                    this.voiceRecording = false;
                    clearInterval(this.recordingTimer);
                    this.recordingTimer = null;

                    if (this.cancelVoiceWhenReady) {
                        this.cancelVoiceWhenReady = false;
                        this.recordedVoice = null;
                        return;
                    }

                    const blobType = this.voiceRecorder?.mimeType || this.voiceChunkType || 'audio/webm';
                    const recording = new Blob(this.voiceChunks, { type: blobType });
                    this.voiceChunks = [];

                    if (recording.size === 0) {
                        this.voiceClientError = 'No audio was captured. Hold the microphone a little longer and try again.';
                        this.recordedVoice = null;
                        return;
                    }

                    if (recording.size > 5 * 1024 * 1024) {
                        this.voiceClientError = 'This voice message is too large. The maximum size is 5 MB.';
                        this.recordedVoice = null;
                        return;
                    }

                    this.recordedVoice = recording;
                }, { once: true });

                this.voiceRecorder.start(1000);
                this.voiceRecording = true;
                this.recordingStartedAt = Date.now();
                this.recordingTimer = setInterval(() => {
                    this.recordingSeconds = Math.floor((Date.now() - this.recordingStartedAt) / 1000);
                }, 250);
            } catch (error) {
                this.voiceClientError = error?.name === 'NotAllowedError' || error?.name === 'PermissionDeniedError'
                    ? 'Microphone access was denied. Allow microphone access in your browser settings and try again.'
                    : 'The microphone could not be started. Check your device and try again.';
            } finally {
                this.voicePreparing = false;
            }
        },
        stopVoiceRecording() {
            if (this.voiceRecorder?.state === 'recording') {
                this.voiceRecorder.stop();
            }
        },
        cancelVoiceRecording() {
            this.voiceClientError = '';
            this.cancelVoiceWhenReady = true;

            if (this.voicePreparing) { return; }
            if (this.voiceRecorder?.state === 'recording') {
                this.voiceRecorder.stop();
                return;
            }

            this.recordedVoice = null;
            this.cancelVoiceWhenReady = false;
        },
        recordingTimeLabel() {
            const minutes = Math.floor(this.recordingSeconds / 60).toString().padStart(2, '0');
            const seconds = (this.recordingSeconds % 60).toString().padStart(2, '0');
            return `${minutes}:${seconds}`;
        },
        async sendRecordedVoice() {
            if (!this.recordedVoice || this.voiceUploading) { return; }

            if (this.recordedVoice.size > 5 * 1024 * 1024) {
                this.voiceClientError = 'This voice message is too large. The maximum size is 5 MB.';
                return;
            }

            const mimeType = (this.recordedVoice.type || this.voiceChunkType || 'audio/webm').split(';')[0].trim().toLowerCase();
            const extensions = {
                'audio/webm': 'webm',
                'video/webm': 'webm',
                'video/x-matroska': 'webm',
                'audio/x-matroska': 'webm',
                'audio/ogg': 'ogg',
                'application/ogg': 'ogg',
                'audio/opus': 'ogg',
                'audio/mp4': 'm4a',
                'video/mp4': 'm4a',
                'audio/x-m4a': 'm4a',
                'audio/mp4a-latm': 'm4a',
                'audio/mpeg': 'mp3',
                'audio/aac': 'm4a',
                'audio/wav': 'wav',
                'audio/x-wav': 'wav',
                'audio/wave': 'wav',
            };
            const extension = extensions[mimeType];

            if (!extension) {
                this.voiceClientError = `This audio format (${mimeType || 'unknown'}) is not supported. Record the message again in a supported browser.`;
                return;
            }

            const file = new File([this.recordedVoice], `voice-message.${extension}`, { type: mimeType });
            this.voiceUploading = true;
            this.voiceClientError = '';
            window.__ddyuswaaLastUploadResponse = null;

            this.$wire.upload('voiceAttachment', file, async () => {
                try {
                    const sent = await this.$wire.$call('sendVoiceMessage');
                    if (sent === true) {
                        this.recordedVoice = null;
                    }
                } catch (error) {
                    this.voiceClientError = error?.message || 'The voice message uploaded, but saving failed. Click Send to retry.';
                } finally {
                    this.voiceUploading = false;
                }
            }, () => {
                this.voiceUploading = false;
                const response = window.__ddyuswaaLastUploadResponse;

                if (!response || response.status === 0) {
                    this.voiceClientError = 'The voice upload could not reach the server. Your recording is still available; check your connection and retry.';
                    return;
                }

                console.error('Ddyuswaa voice upload failed.', response);

                if (response.status === 422) {
                    if (response.body.toLowerCase().includes('unable to create a temporary file')) {
                        this.voiceClientError = 'PHP could not create a temporary upload file. Restart the local PHP server and check that TEMP and TMP point to a writable folder. Your recording is still available; retry the upload.';
                        return;
                    }

                    let field = 'voiceAttachment';
                    let reason = 'The server rejected the uploaded file.';

                    try {
                        const errors = JSON.parse(response.body)?.errors;
                        const firstError = Object.entries(errors || {})[0];

                        if (firstError) {
                            field = firstError[0].replace(/^files(?:\.0)?$/, 'voiceAttachment');
                            reason = Array.isArray(firstError[1]) ? firstError[1][0] : String(firstError[1]);
                        }
                    } catch (_) {
                        reason = response.body || reason;
                    }

                    this.voiceClientError = `The server rejected ${field} (HTTP 422): ${reason} Your recording is still available; retry the upload.`;
                    return;
                }

                const messages = {
                    401: 'The voice upload link was rejected. Refresh the page to get a new link, then retry your recording.',
                    403: 'The server refused the voice upload link. Refresh the page and retry your recording.',
                    413: 'The server upload limit is smaller than this recording. Your recording is still available; try a shorter clip.',
                    419: 'Your session expired during the upload. Refresh the page, then retry your recording.',
                    429: 'The server is receiving too many uploads right now. Wait a minute and retry your recording.',
                };

                this.voiceClientError = messages[response.status]
                    || `The voice upload failed with HTTP ${response.status}. Your recording is still available; retry the upload. The exact response is in the browser console.`;
            });
        },
        startVoiceMode() {
            const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;

            if (!Recognition) {
                this.voiceModeError = 'Voice mode is not supported by this browser. Try a browser with Web Speech recognition support.';
                return;
            }

            if (!window.speechSynthesis || typeof window.SpeechSynthesisUtterance === 'undefined') {
                this.voiceModeError = 'Voice replies are not supported by this browser.';
                return;
            }

            this.voiceModeError = '';
            this.voiceModeActive = true;
            this.voiceModeLanguage = document.documentElement.lang || navigator.language || 'en-US';
            this.startVoiceListening();
        },
        startVoiceListening() {
            if (!this.voiceModeActive) { return; }

            const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            const recognition = new Recognition();
            recognition.lang = this.voiceModeLanguage;
            recognition.continuous = false;
            recognition.interimResults = false;
            this.voiceRecognition = recognition;
            this.voiceModeState = 'listening';

            recognition.onresult = async (event) => {
                const transcript = Array.from(event.results)
                    .map((result) => result[0]?.transcript ?? '')
                    .join(' ')
                    .trim();

                if (!transcript || !this.voiceModeActive) { return; }

                this.voiceModeError = '';
                this.voiceModeState = 'thinking';
                recognition.stop();

                try {
                    const sent = await this.$wire.$call('sendVoiceTranscript', transcript);
                    if (!sent && this.voiceModeActive && this.voiceModeState === 'thinking') {
                        this.voiceModeError = 'That message could not be sent. Please try speaking again.';
                        this.startVoiceListening();
                    }
                } catch (error) {
                    if (this.voiceModeActive) {
                        this.voiceModeError = 'That message could not be sent. Please try speaking again.';
                        this.startVoiceListening();
                    }
                }
            };

            recognition.onerror = (event) => {
                if (!this.voiceModeActive) { return; }

                if (event.error === 'not-allowed' || event.error === 'service-not-allowed') {
                    this.voiceModeError = 'Microphone access was denied. Allow microphone access in your browser settings and try again.';
                    this.exitVoiceMode();
                    return;
                }

                if (event.error === 'audio-capture') {
                    this.voiceModeError = 'No microphone is available. Check your device and try again.';
                    this.exitVoiceMode();
                    return;
                }

                if (event.error !== 'no-speech') {
                    this.voiceModeError = 'Speech recognition stopped. Try voice mode again.';
                    this.exitVoiceMode();
                }
            };

            recognition.onend = () => {
                if (this.voiceRecognition === recognition) {
                    this.voiceRecognition = null;
                }

                if (this.voiceModeActive && this.voiceModeState === 'listening') {
                    setTimeout(() => this.startVoiceListening(), 250);
                }
            };

            try {
                recognition.start();
            } catch (error) {
                this.voiceModeError = 'Speech recognition could not start. Try voice mode again.';
                this.exitVoiceMode();
            }
        },
        speakVoiceReply(reply) {
            if (!this.voiceModeActive) { return; }

            const text = reply.trim();
            if (!text) {
                this.startVoiceListening();
                return;
            }

            this.voiceRecognition?.stop();
            this.voiceRecognition = null;
            window.speechSynthesis.cancel();

            const utterance = new SpeechSynthesisUtterance(text);
            utterance.lang = this.voiceModeLanguage;
            utterance.onend = () => {
                if (this.voiceModeActive) {
                    this.startVoiceListening();
                }
            };
            utterance.onerror = () => {
                if (this.voiceModeActive) {
                    this.voiceModeError = 'The reply could not be read aloud. Listening will continue.';
                    this.startVoiceListening();
                }
            };

            this.voiceModeState = 'speaking';
            window.speechSynthesis.speak(utterance);
        },
        finishVoiceReply() {
            const reply = this.streamText;
            this.streamText = '';
            this.$wire.$refresh();

            if (this.voiceModeActive) {
                this.speakVoiceReply(reply);
            }
        },
        exitVoiceMode() {
            this.voiceModeActive = false;
            this.voiceModeState = '';
            this.voiceRecognition?.stop();
            this.voiceRecognition = null;
            window.speechSynthesis?.cancel();
        },
        toggleDictation() {
            if (this.dictating) {
                this.stopDictation();
                return;
            }

            const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;

            if (!Recognition) {
                this.voiceClientError = 'Voice dictation is not supported by this browser. Use the + menu to record a voice clip instead.';
                return;
            }

            if (this.voiceModeActive) {
                this.exitVoiceMode();
            }

            this.voiceClientError = '';
            const input = this.$refs.composerInput;
            this.dictationBaseText = (input?.value ?? '').trimEnd();

            const recognition = new Recognition();
            recognition.lang = document.documentElement.lang || navigator.language || 'en-US';
            recognition.continuous = true;
            recognition.interimResults = true;
            this.dictationRecognition = recognition;
            this.dictating = true;

            recognition.onresult = (event) => {
                let transcript = '';
                for (let i = 0; i < event.results.length; i++) {
                    transcript += event.results[i][0]?.transcript ?? '';
                }
                const spoken = transcript.trim();
                const combined = [this.dictationBaseText, spoken].filter(Boolean).join(' ');
                if (input) {
                    input.value = combined;
                    input.style.height = 'auto';
                    input.style.height = Math.min(input.scrollHeight, 160) + 'px';
                }
                this.$wire.set('input', combined, false);
            };

            recognition.onerror = (event) => {
                if (event.error === 'not-allowed' || event.error === 'service-not-allowed') {
                    this.voiceClientError = 'Microphone access was denied. Allow microphone access in your browser settings and try again.';
                } else if (event.error === 'audio-capture') {
                    this.voiceClientError = 'No microphone is available. Check your device and try again.';
                } else if (event.error !== 'no-speech' && event.error !== 'aborted') {
                    this.voiceClientError = 'Voice dictation stopped unexpectedly. Please try again.';
                }
                this.stopDictation();
            };

            recognition.onend = () => {
                if (this.dictationRecognition === recognition) {
                    this.dictationRecognition = null;
                }
                this.dictating = false;
            };

            try {
                recognition.start();
            } catch (error) {
                this.voiceClientError = 'Voice dictation could not start. Please try again.';
                this.stopDictation();
            }
        },
        stopDictation() {
            const recognition = this.dictationRecognition;
            this.dictationRecognition = null;
            this.dictating = false;
            try {
                recognition?.stop();
            } catch (error) {
                // Ignore if already stopped.
            }
        },
        async startStream() {
            if (this.streaming) { return; }
            this.streaming = true;
            this.streamText = '';
            this.streamError = null;
            this.streamController = new AbortController();
            try {
                const response = await fetch(this.streamUrl, {
                    method: 'POST',
                    signal: this.streamController.signal,
                    headers: {
                        'Accept': 'text/event-stream',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? '',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                if (!response.ok || !response.body) { throw new Error('stream failed'); }
                const reader = response.body.getReader();
                const decoder = new TextDecoder();
                let buffer = '';
                let finished = false;
                while (!finished) {
                    const { value, done } = await reader.read();
                    if (done) { break; }
                    buffer += decoder.decode(value, { stream: true });
                    const parts = buffer.split('\n\n');
                    buffer = parts.pop();
                    for (const part of parts) {
                        const line = part.split('\n').find((row) => row.startsWith('data:'));
                        if (!line) { continue; }
                        const payload = JSON.parse(line.slice(5).trim());
                        if (payload.text) {
                            this.streamText += payload.text;
                            this.scrollMessagesToBottomIfFollowing();
                        }
                        if (payload.error) { this.streamError = payload.error; this.streamText = ''; finished = true; }
                        if (payload.done) { finished = true; }
                    }
                }
                await reader.cancel();
                if (!this.streamError) {
                    window.dispatchEvent(new CustomEvent('stream-finished'));
                } else if (this.voiceModeActive) {
                    this.startVoiceListening();
                }
            } catch (error) {
                this.streamText = '';
                if (!this.streamController?.signal.aborted) {
                    this.streamError = 'Sorry, the reply could not be loaded. Please try again.';
                    if (this.voiceModeActive) {
                        this.startVoiceListening();
                    }
                }
            } finally {
                this.streaming = false;
                this.streamController = null;
                this.$nextTick(() => this.scrollMessagesToBottomIfFollowing());
            }
        },
        stopStream() {
            this.streamController?.abort();
            this.streamText = '';
            this.streamError = 'Generation stopped. You can try again when ready.';
            if (this.voiceModeActive) {
                this.startVoiceListening();
            }
        },
        openArtifact(detail) {
            this.artifactKind = detail.kind || 'code';
            this.artifactTitle = detail.title || 'Code';
            this.artifactLanguage = detail.language || '';
            this.artifactCode = detail.code || '';
            this.artifactPreviewHtml = detail.previewHtml || '';
            this.artifactTab = this.artifactKind === 'code' ? 'code' : 'preview';
            this.artifactCopied = false;
            this.artifactOpen = true;
            this.$nextTick(() => this.$refs.artifactClose?.focus());
        },
        closeArtifact() {
            this.artifactOpen = false;
        },
        openDocument(button) {
            const container = button.closest('[data-markdown]');
            const markdown = container?.dataset.markdown || '';
            const md = container?.querySelector('.md');
            let previewHtml = '';

            if (md) {
                const clone = md.cloneNode(true);
                clone.querySelectorAll('.code-block-header').forEach((header) => header.remove());
                clone.querySelectorAll('.code-block').forEach((wrapper) => {
                    const pre = wrapper.querySelector('pre');
                    if (pre) { wrapper.replaceWith(pre); }
                });
                previewHtml = clone.innerHTML;
            }

            this.openArtifact({
                kind: 'document',
                language: 'Markdown',
                title: 'Document',
                code: markdown,
                previewHtml,
            });
        },
        async copyArtifact() {
            try {
                await navigator.clipboard.writeText(this.artifactCode);
                this.artifactCopied = true;
            } catch (_) {
                this.artifactCopied = false;
            }

            setTimeout(() => { this.artifactCopied = false; }, 1500);
        },
        downloadArtifact() {
            const extensions = {
                html: 'html', htm: 'html', css: 'css', js: 'js', javascript: 'js', json: 'json',
                php: 'php', py: 'py', python: 'py', sql: 'sql', md: 'md', markdown: 'md',
                xml: 'xml', yaml: 'yaml', yml: 'yml', sh: 'sh', bash: 'sh', ts: 'ts',
            };
            const extension = this.artifactKind === 'document'
                ? 'md'
                : (extensions[(this.artifactLanguage || '').toLowerCase()] || 'txt');
            const filename = (this.artifactKind === 'document' ? 'ddyuswaa-document' : 'ddyuswaa-code') + '.' + extension;
            const blob = new Blob([this.artifactCode], { type: 'text/plain;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');

            link.href = url;
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            link.remove();
            URL.revokeObjectURL(url);
        }
    }"
    x-on:change.capture="if ($event.target.matches('input[type=file]')) handleAttachmentInput($event)"
    x-on:paste="handlePaste($event)"
    x-on:dragenter.prevent="if ($event.dataTransfer?.types?.includes('Files')) { dragDepth++; attachmentDragActive = true; }"
    x-on:dragover.prevent
    x-on:dragleave.prevent="dragDepth = Math.max(0, dragDepth - 1); if (dragDepth === 0) { attachmentDragActive = false; }"
    x-on:drop.prevent="handleDrop($event)"
    x-on:ddyuswaa-open-panel.window="openArtifact($event.detail)"
    x-on:keydown.escape.window="if (artifactOpen) closeArtifact()"
    x-on:message-sent.window="$nextTick(() => { scrollMessagesToBottomIfFollowing(); startStream(); })"
    x-on:stream-finished.window="finishVoiceReply()"
    x-on:scroll-bottom.window="$nextTick(() => scrollMessagesToBottomIfFollowing())">
    <div x-cloak x-show="attachmentDragActive" class="pointer-events-none fixed inset-0 z-50 flex items-center justify-center bg-stone-950/40 p-6" aria-hidden="true">
        <div class="rounded-2xl border-2 border-dashed border-stone-300 bg-white px-8 py-6 text-center text-sm font-medium text-stone-700 shadow-xl dark:border-stone-600 dark:bg-stone-900 dark:text-stone-200">
            Drop files to attach them
        </div>
    </div>
    <header
        class="relative z-10 flex h-16 shrink-0 items-center justify-between gap-3 border-b border-stone-100 bg-white/90 px-4 pl-16 backdrop-blur md:px-8 dark:border-stone-800 dark:bg-stone-950/90">
        <span class="w-10 shrink-0 md:hidden" aria-hidden="true"></span>
        <div class="flex min-w-0 flex-col items-center text-center">
            <h1 class="max-w-xl truncate text-sm font-medium text-stone-700 dark:text-stone-200">{{ $conversation->title }}</h1>
            @if ($project)
                <span class="max-w-xs truncate text-[11px] text-stone-500 dark:text-stone-400">Project: {{ $project->name }}</span>
            @endif
        </div>
        <a href="{{ route('chats.export', $conversation) }}"
            class="shrink-0 rounded-lg px-2.5 py-1.5 text-xs font-medium text-stone-600 transition hover:bg-stone-100 hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:text-stone-300 dark:hover:bg-stone-800 dark:hover:text-white"
            title="Export this chat as Markdown" aria-label="Export this chat as Markdown">
            Export
        </a>
    </header>

    <style>
        .md>*+* {
            margin-top: .75rem;
        }

        .md h1,
        .md h2,
        .md h3 {
            font-weight: 600;
            margin-top: 1.25rem;
        }

        .md h1 {
            font-size: 1.25rem;
        }

        .md h2 {
            font-size: 1.15rem;
        }

        .md h3 {
            font-size: 1.05rem;
        }

        .md ul {
            list-style: disc;
            padding-left: 1.25rem;
        }

        .md ol {
            list-style: decimal;
            padding-left: 1.25rem;
        }

        .md code {
            background: rgb(var(--color-stone-100));
            padding: .1rem .3rem;
            border-radius: .25rem;
            font-size: .9em;
        }

        .dark .md code {
            background: rgb(var(--color-stone-800));
        }

        .md pre {
            background: #292524;
            color: #fafaf9;
            padding: 1rem;
            border-radius: .75rem;
            overflow-x: auto;
        }

        .md pre code {
            background: none;
            padding: 0;
        }

        .md a {
            text-decoration: underline;
            text-underline-offset: 2px;
        }

        .md hr {
            border-color: rgb(var(--color-stone-200));
        }

        .dark .md hr {
            border-color: rgb(var(--color-stone-700));
        }

        .chat-messages {
            min-height: 0;
            overscroll-behavior: contain;
            scrollbar-color: rgb(var(--color-stone-400)) transparent;
            scrollbar-width: thin;
            -webkit-overflow-scrolling: touch;
        }

        .chat-messages::-webkit-scrollbar {
            width: 8px;
        }

        .chat-messages::-webkit-scrollbar-track {
            background: transparent;
        }

        .chat-messages::-webkit-scrollbar-thumb {
            border: 2px solid transparent;
            border-radius: 9999px;
            background-clip: content-box;
            background-color: rgb(var(--color-stone-400));
        }

        .chat-messages::-webkit-scrollbar-thumb:hover {
            background-color: rgb(var(--color-stone-500));
        }

        @media (prefers-reduced-motion: reduce) {
            .chat-messages {
                scroll-behavior: auto;
            }
        }
    </style>

    <div x-ref="messages" class="chat-messages min-h-0 flex-1 overflow-x-hidden overflow-y-auto focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-stone-400" tabindex="0" role="log" aria-label="Chat messages" aria-live="polite"
        x-on:scroll.passive="handleMessagesScroll()">
        <div x-ref="messagesContent" class="mx-auto flex min-h-full w-full max-w-3xl flex-col gap-6 px-4 pb-10 pt-6 sm:px-8 sm:pb-12 sm:pt-8">
        @if ($messages->isEmpty())
            <div class="flex flex-1 flex-col items-center justify-center pb-16 text-center">
                <div
                    class="mb-5 flex h-12 w-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-700 dark:bg-stone-800 dark:text-stone-200">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 3v2m0 14v2M3 12h2m14 0h2M5.64 5.64l1.42 1.42m9.88 9.88 1.42 1.42m0-12.72-1.42 1.42m-9.88 9.88-1.42 1.42M8 15.5c.7.9 2.05 1.5 4 1.5s3.3-.6 4-1.5M9 9h.01M15 9h.01" />
                    </svg>
                </div>
                <h2 class="text-xl font-semibold tracking-tight text-stone-800 dark:text-stone-100">Where should we start?
                </h2>
                <p class="mt-2 text-sm text-stone-500 dark:text-stone-400">Ask a question or tell me what you’re working on.
                </p>
            </div>
        @endif
        @php
            $lastMessageId = $messages->last()?->id;
        @endphp
        @foreach ($messages as $message)
            <div wire:key="m-{{ $message->id }}"
                class="group flex {{ $message->role === 'user' ? 'justify-end' : 'justify-start' }}">
                @if ($message->role === 'user')
                    <div class="flex min-w-0 max-w-[88%] flex-col items-end gap-2 sm:max-w-[80%]">
                        @foreach ($message->attachmentItems() as $item)
                            @php
                                $itemUrl = $item->exists
                                    ? route('chats.messages.image', [$conversation, $message, $item])
                                    : route('chats.messages.image', [$conversation, $message]);
                            @endphp
                            @if ($item->isAudio())
                                <audio controls preload="metadata" class="block w-full max-w-[280px] rounded-xl sm:max-w-sm" aria-label="Voice message audio player"
                                    src="{{ $itemUrl }}"></audio>
                            @elseif ($item->isImage())
                                <img src="{{ $itemUrl }}" alt="Image attached to message" class="max-h-80 max-w-full rounded-xl object-contain">
                            @else
                                <a href="{{ $itemUrl }}" target="_blank" rel="noopener"
                                    class="flex max-w-full items-center gap-2 rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm font-medium text-stone-800 shadow-sm transition hover:bg-stone-100 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100 dark:hover:bg-stone-800">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-stone-100 text-[10px] font-semibold tracking-wide text-stone-600 dark:bg-stone-800 dark:text-stone-200">{{ strtoupper($item->extension() ?: 'FILE') }}</span>
                                    <span class="truncate">{{ $item->name ?? 'Document' }}</span>
                                </a>
                            @endif
                        @endforeach
                        @if ($editingMessageId === $message->id)
                            <form wire:submit="saveEdit"
                                @if ($message->id < $lastMessageId) wire:confirm="Save this edit and regenerate the reply? All messages after this one will be deleted." @endif
                                class="w-full rounded-2xl border border-stone-200 bg-white p-2 shadow-sm dark:border-stone-700 dark:bg-stone-900">
                                <textarea wire:model="editingContent" rows="3" aria-label="Edit message"
                                    x-init="$nextTick(() => $el.focus())"
                                    x-on:keydown.escape="$wire.cancelEdit()"
                                    class="block w-full resize-none border-0 bg-transparent px-1 py-1 text-[15px] leading-6 text-stone-900 focus:ring-0 dark:text-stone-100"></textarea>
                                @error('editingContent')
                                    <p role="alert" class="mt-1 px-1 text-xs text-amber-700 dark:text-amber-300">{{ $message }}</p>
                                @enderror
                                <div class="mt-2 flex flex-wrap items-center justify-end gap-2">
                                    <button type="button" wire:click="cancelEdit"
                                        class="rounded-lg px-3 py-1.5 text-xs font-medium text-stone-500 transition hover:bg-stone-100 hover:text-stone-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:text-stone-400 dark:hover:bg-stone-800 dark:hover:text-stone-100">Cancel</button>
                                    <button type="submit" wire:loading.attr="disabled" wire:target="saveEdit"
                                        class="rounded-lg bg-stone-900 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 disabled:opacity-50 dark:bg-stone-100 dark:text-stone-900 dark:hover:bg-white">Save and regenerate</button>
                                </div>
                            </form>
                        @else
                            <div class="max-w-full break-words rounded-2xl rounded-br-md bg-stone-900 px-4 py-2.5 text-[15px] leading-6 text-white dark:bg-stone-100 dark:text-stone-900">
                                {!! nl2br(e($message->content)) !!}
                            </div>
                            <div class="flex items-center gap-1">
                                <button type="button" wire:click="startEdit({{ $message->id }})" :disabled="streaming"
                                    class="rounded-md px-2 py-1 text-xs text-stone-500 transition hover:bg-stone-100 hover:text-stone-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 disabled:opacity-50 sm:opacity-0 sm:group-hover:opacity-100 sm:focus-visible:opacity-100 dark:text-stone-400 dark:hover:bg-stone-800 dark:hover:text-stone-100"
                                    aria-label="Edit message">Edit</button>
                                @if ($message->id === $lastMessageId)
                                    <button type="button" wire:click="retryReply" :disabled="streaming"
                                        class="rounded-md px-2 py-1 text-xs text-stone-500 transition hover:bg-stone-100 hover:text-stone-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 disabled:opacity-50 dark:text-stone-400 dark:hover:bg-stone-800 dark:hover:text-stone-100"
                                        aria-label="Retry reply">Retry reply</button>
                                @endif
                            </div>
                        @endif
                    </div>
                @else
                    <div class="group flex w-full gap-3" x-data="{ copied: false }" data-markdown="{{ $message->content }}">
                        <div class="mt-1 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-stone-900 text-[11px] font-semibold text-white dark:bg-stone-100 dark:text-stone-900"
                            aria-hidden="true">J</div>
                        <div class="min-w-0 flex-1">
                            <div class="md text-[15px] leading-7 text-stone-800 dark:text-stone-200">
                                {!! str($message->content)->markdown(['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                            </div>
                            <div class="mt-1 flex flex-wrap items-center gap-1">
                                <button type="button"
                                    x-on:click="navigator.clipboard.writeText(@js($message->content)).then(() => { copied = true; setTimeout(() => copied = false, 1500); })"
                                    class="rounded-md px-2 py-1 text-xs text-stone-500 transition hover:bg-stone-100 hover:text-stone-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 sm:opacity-0 sm:group-hover:opacity-100 sm:focus-visible:opacity-100 dark:text-stone-400 dark:hover:bg-stone-800 dark:hover:text-stone-100"
                                    aria-label="Copy reply">
                                    <span x-text="copied ? 'Copied' : 'Copy'">Copy</span>
                                </button>
                                @if (mb_strlen($message->content) >= 1200)
                                    <button type="button" x-on:click="openDocument($el)"
                                        class="rounded-md px-2 py-1 text-xs text-stone-500 transition hover:bg-stone-100 hover:text-stone-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 sm:opacity-0 sm:group-hover:opacity-100 sm:focus-visible:opacity-100 dark:text-stone-400 dark:hover:bg-stone-800 dark:hover:text-stone-100"
                                        aria-label="Open reply in side panel">Open</button>
                                @endif
                                @if ($loop->last)
                                    <button type="button" wire:click="regenerate" wire:loading.attr="disabled"
                                        wire:target="regenerate,getReply"
                                        class="rounded-md px-2 py-1 text-xs text-stone-500 transition hover:bg-stone-100 hover:text-stone-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 disabled:opacity-50 sm:opacity-0 sm:group-hover:opacity-100 sm:focus-visible:opacity-100 dark:text-stone-400 dark:hover:bg-stone-800 dark:hover:text-stone-100"
                                        aria-label="Regenerate reply">
                                        Regenerate
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endforeach

        <div x-show="streamText !== ''" class="flex justify-start" role="status" aria-live="polite">
            <div class="flex w-full gap-3">
                <div class="mt-1 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-stone-900 text-[11px] font-semibold text-white dark:bg-stone-100 dark:text-stone-900"
                    aria-hidden="true">J</div>
                <div class="min-w-0 flex-1">
                    <div class="whitespace-pre-wrap break-words text-[15px] leading-7 text-stone-800 dark:text-stone-200"><span x-text="streamText"></span><span class="ml-0.5 inline-block h-4 w-1 animate-pulse align-middle bg-stone-400 dark:bg-stone-500" aria-hidden="true"></span></div>
                </div>
            </div>
        </div>

        <div x-show="streaming && streamText === ''" class="flex justify-start" role="status" aria-live="polite">
            <div class="animate-pulse text-[15px] text-stone-500 dark:text-stone-400">Thinking…</div>
        </div>

        <div x-show="streaming" class="flex justify-start">
            <div class="ml-10">
                <button type="button" x-on:click="stopStream()" class="rounded-md px-2 py-1 text-xs text-stone-500 hover:bg-stone-100 dark:text-stone-400 dark:hover:bg-stone-800">Stop generating</button>
            </div>
        </div>

        <div wire:loading wire:target="getReply,regenerate,send" class="flex justify-start" role="status" aria-live="polite">
            <div class="animate-pulse text-[15px] text-stone-500 dark:text-stone-400">Thinking…</div>
        </div>
        </div>
    </div>

    <div x-ref="composer"
        class="shrink-0 bg-gradient-to-t from-white via-white to-white/0 px-4 pb-4 pt-6 sm:px-8 sm:pb-6 sm:pt-10 dark:from-stone-950 dark:via-stone-950 dark:to-stone-950/0">
        <div class="mx-auto w-full max-w-3xl">
            @if ($error)
                <div role="alert"
                    class="mb-3 flex items-center justify-between gap-3 rounded-xl bg-red-50 px-4 py-2.5 text-sm text-red-800 dark:bg-red-950 dark:text-red-200">
                    <p>{{ $error }}</p>
                    @if ($canRetry)
                        <button type="button" wire:click="getReply" wire:loading.attr="disabled" wire:target="getReply"
                            class="shrink-0 rounded-lg border border-red-300 px-3 py-1 font-medium hover:bg-red-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400 disabled:opacity-50 dark:border-red-800 dark:hover:bg-red-900">
                            Try again
                        </button>
                    @endif
                </div>
            @endif
            <div x-show="streamError" x-cloak role="alert"
                class="mb-3 flex items-center justify-between gap-3 rounded-xl bg-red-50 px-4 py-2.5 text-sm text-red-800 dark:bg-red-950 dark:text-red-200">
                <p x-text="streamError"></p>
                <button type="button" x-on:click="startStream()"
                    class="shrink-0 rounded-lg border border-red-300 px-3 py-1 font-medium hover:bg-red-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400 dark:border-red-800 dark:hover:bg-red-900">
                    Try again
                </button>
            </div>
            @if ($memoryNotice)
                <p role="status" class="mb-3 rounded-xl bg-stone-100 px-4 py-2.5 text-sm text-stone-700 dark:bg-stone-800 dark:text-stone-200">{{ $memoryNotice }}</p>
            @endif
            @error('input')
                <p role="alert"
                    class="mb-3 rounded-xl bg-amber-50 px-4 py-2.5 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-200">
                    {{ $message }}
                </p>
            @enderror
            @php
                $attachmentErrors = collect($errors->getBag('default')->messages())
                    ->filter(fn ($messages, $key) => $key === 'attachments' || str_starts_with($key, 'attachments.'))
                    ->flatten()
                    ->values();
            @endphp
            @if ($attachmentErrors->isNotEmpty())
                <div x-cloak x-show="!attachmentClientError" role="alert" class="mb-3 rounded-xl bg-amber-50 px-4 py-2.5 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-200">
                    @foreach ($attachmentErrors as $attachmentError)
                        <p>{{ $attachmentError }}</p>
                    @endforeach
                </div>
            @endif
            @error('voiceAttachment')
                <p x-cloak x-show="!voiceClientError" role="alert" class="mb-3 rounded-xl bg-amber-50 px-4 py-2.5 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-200">{{ $message }}</p>
            @enderror
            <p x-cloak x-show="voiceClientError" role="alert" class="mb-3 rounded-xl bg-amber-50 px-4 py-2.5 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-200" x-text="voiceClientError"></p>
            <p x-cloak x-show="voiceModeError" role="alert" class="mb-3 rounded-xl bg-amber-50 px-4 py-2.5 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-200" x-text="voiceModeError"></p>
            <div x-cloak x-show="voiceModeActive" class="mb-3 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-sm text-emerald-950 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-100">
                <p x-show="voiceModeState === 'listening'" role="status" class="flex items-center gap-2"><span class="h-2 w-2 animate-pulse rounded-full bg-emerald-600"></span>Listening</p>
                <p x-show="voiceModeState === 'thinking'" role="status" class="animate-pulse">Thinking</p>
                <p x-show="voiceModeState === 'speaking'" role="status" class="flex items-center gap-2"><span class="h-2 w-2 animate-pulse rounded-full bg-emerald-600"></span>Speaking</p>
                <button type="button" x-on:click="exitVoiceMode()" class="rounded-lg px-3 py-1.5 font-medium text-emerald-900 hover:bg-emerald-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 dark:text-emerald-100 dark:hover:bg-emerald-900/60">Exit voice mode</button>
            </div>
            <div x-cloak x-show="voicePreparing || voiceRecording || recordedVoice || voiceUploading" class="mb-3 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-sm text-emerald-950 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-100">
                <p x-show="voicePreparing" role="status">Waiting for microphone access…</p>
                <p x-show="voiceRecording" role="status" class="flex items-center gap-2"><span class="h-2 w-2 animate-pulse rounded-full bg-red-500"></span>Recording <span class="font-mono tabular-nums" x-text="recordingTimeLabel()"></span></p>
                <p x-show="recordedVoice && !voiceUploading" role="status">Voice message ready <span class="font-mono tabular-nums" x-text="recordingTimeLabel()"></span></p>
                <p x-show="voiceUploading" role="status">Uploading voice message…</p>
                <div class="flex items-center gap-2">
                    <button type="button" x-show="voiceRecording" x-on:click="stopVoiceRecording()" class="rounded-lg bg-emerald-800 px-3 py-1.5 font-medium text-white hover:bg-emerald-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 dark:bg-emerald-200 dark:text-emerald-950 dark:hover:bg-white">Stop</button>
                    <button type="button" x-show="voicePreparing || voiceRecording || recordedVoice" x-on:click="cancelVoiceRecording()" class="rounded-lg px-3 py-1.5 font-medium text-emerald-900 hover:bg-emerald-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 dark:text-emerald-100 dark:hover:bg-emerald-900/60">Cancel</button>
                    <button type="button" x-show="recordedVoice && !voiceUploading" x-on:click="sendRecordedVoice()" class="rounded-lg bg-emerald-800 px-3 py-1.5 font-medium text-white hover:bg-emerald-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 dark:bg-emerald-200 dark:text-emerald-950 dark:hover:bg-white">Send</button>
                </div>
            </div>
            <p x-cloak x-show="attachmentClientError" role="alert" class="mb-3 rounded-xl bg-amber-50 px-4 py-2.5 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-200" x-text="attachmentClientError"></p>
            <div x-cloak x-show="attachmentUploading" role="status" aria-live="polite" class="mb-3 rounded-xl border border-stone-200 p-3 dark:border-stone-700">
                <div class="flex items-center justify-between text-xs font-medium text-stone-600 dark:text-stone-300">
                    <span>Uploading file…</span>
                    <span class="font-mono tabular-nums" x-text="attachmentProgress + '%'"></span>
                </div>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-stone-200 dark:bg-stone-700">
                    <div class="h-full rounded-full bg-stone-900 transition-all dark:bg-stone-100" :style="`width: ${attachmentProgress}%`"></div>
                </div>
            </div>
            @if (count($attachments) > 0)
                <div class="mb-3 space-y-2">
                    @foreach ($attachments as $index => $file)
                        @php
                            $attachmentBytes = $file->getSize();
                            $attachmentSizeLabel = $attachmentBytes >= 1048576
                                ? number_format($attachmentBytes / 1048576, 1).' MB'
                                : number_format(max(1, $attachmentBytes / 1024), 0).' KB';
                            $attachmentExtension = strtoupper(pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION) ?: 'FILE');
                            $attachmentTypeLabel = match (true) {
                                $file->isPreviewable() => $attachmentExtension.' image',
                                $attachmentExtension === 'PDF' => 'PDF document',
                                default => $attachmentExtension.' file',
                            };
                        @endphp
                        <div wire:key="attachment-{{ $index }}-{{ $file->getFilename() }}" class="flex items-center gap-3 rounded-xl border border-stone-200 p-2 dark:border-stone-700">
                            @if ($file->isPreviewable())
                                <img src="{{ $file->temporaryUrl() }}" alt="Selected image preview" class="h-16 w-16 shrink-0 rounded-lg object-cover ring-1 ring-stone-200 dark:ring-stone-700">
                            @else
                                <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-lg bg-stone-100 text-xs font-semibold tracking-wide text-stone-600 dark:bg-stone-800 dark:text-stone-300">{{ $attachmentExtension }}</span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-stone-700 dark:text-stone-200">{{ $file->getClientOriginalName() }}</p>
                                <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">{{ $attachmentTypeLabel }} · {{ $attachmentSizeLabel }}</p>
                            </div>
                            <button type="button" x-on:click="attachmentClientError = ''; attachmentProgress = 0" wire:click="removeAttachment({{ $index }})"
                                class="rounded-lg px-2 py-1 text-xs text-stone-500 hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:hover:bg-stone-800">Remove</button>
                        </div>
                    @endforeach
                </div>
            @endif
            <div x-cloak x-show="showJumpToLatest" class="mb-3 flex justify-center">
                <button type="button" x-on:click="scrollMessagesToBottomSmooth()"
                    class="inline-flex min-h-10 items-center gap-2 rounded-full border border-stone-200 bg-white px-4 py-2 text-sm font-medium text-stone-700 shadow-lg hover:bg-stone-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stone-500 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-200 dark:hover:bg-stone-800"
                    aria-label="Jump to latest message">
                    <span>Jump to latest</span>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7" />
                    </svg>
                </button>
            </div>
            <form wire:submit="send"
                x-on:submit="stopDictation()"
                data-has-attachment="{{ count($attachments) > 0 ? '1' : '0' }}"
                class="flex items-end gap-2 rounded-[26px] border border-stone-200 bg-white px-2.5 py-1.5 shadow-[0_8px_30px_rgba(0,0,0,0.07)] transition focus-within:border-stone-300 dark:border-stone-700 dark:bg-stone-900 dark:focus-within:border-stone-600">
                <div class="relative mb-0.5 shrink-0" @click.outside="composerMenuOpen = false" @keydown.escape.window="composerMenuOpen = false">
                    <button type="button"
                        x-on:click="composerMenuOpen = !composerMenuOpen"
                        aria-haspopup="menu"
                        :aria-expanded="composerMenuOpen.toString()"
                        aria-label="Open attachments and voice menu"
                        title="Attach or voice"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-full text-stone-600 transition hover:bg-stone-100 hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:text-stone-300 dark:hover:bg-stone-800 dark:hover:text-white">
                        <svg class="h-4 w-4 transition-transform duration-150" :class="composerMenuOpen ? 'rotate-45' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                        </svg>
                    </button>

                    <div x-cloak x-show="composerMenuOpen" x-transition
                        role="menu" aria-label="Attachments and voice options"
                        class="absolute bottom-full left-0 z-20 mb-2 w-56 rounded-2xl border border-stone-200 bg-white p-1.5 shadow-xl dark:border-stone-700 dark:bg-stone-900">
                        <button type="button" role="menuitem"
                            x-on:click="composerMenuOpen = false; $refs.imageFileInput.click()"
                            class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-sm text-stone-700 transition hover:bg-stone-100 focus:bg-stone-100 focus:outline-none dark:text-stone-200 dark:hover:bg-stone-800 dark:focus:bg-stone-800">
                            <svg class="h-4 w-4 shrink-0 text-stone-500 dark:text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path stroke-linecap="round" stroke-linejoin="round" d="m21 15-5-5L5 21"/></svg>
                            <span>Add image</span>
                        </button>
                        <button type="button" role="menuitem"
                            x-on:click="composerMenuOpen = false; $refs.docFileInput.click()"
                            class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-sm text-stone-700 transition hover:bg-stone-100 focus:bg-stone-100 focus:outline-none dark:text-stone-200 dark:hover:bg-stone-800 dark:focus:bg-stone-800">
                            <svg class="h-4 w-4 shrink-0 text-stone-500 dark:text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 13h8M8 17h8"/></svg>
                            <span>Add file (PDF, text)</span>
                        </button>
                        <div class="my-1 border-t border-stone-100 dark:border-stone-800"></div>
                        <button type="button" role="menuitem"
                            x-show="!voicePreparing && !voiceRecording && !recordedVoice && !voiceUploading"
                            :disabled="streaming || voiceModeActive"
                            x-on:click="composerMenuOpen = false; startVoiceRecording()"
                            class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-sm text-stone-700 transition hover:bg-stone-100 focus:bg-stone-100 focus:outline-none disabled:opacity-50 dark:text-stone-200 dark:hover:bg-stone-800 dark:focus:bg-stone-800">
                            <svg class="h-4 w-4 shrink-0 text-stone-500 dark:text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3" fill="currentColor"/></svg>
                            <span>Record voice clip</span>
                        </button>
                        <button type="button" role="menuitem"
                            x-show="!voiceModeActive"
                            :disabled="streaming || voicePreparing || voiceRecording || recordedVoice || voiceUploading"
                            x-on:click="composerMenuOpen = false; startVoiceMode()"
                            class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-sm text-stone-700 transition hover:bg-stone-100 focus:bg-stone-100 focus:outline-none disabled:opacity-50 dark:text-stone-200 dark:hover:bg-stone-800 dark:focus:bg-stone-800">
                            <svg class="h-4 w-4 shrink-0 text-stone-500 dark:text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18m-4-14v10m8-10v10M4 9v6m16-6v6"/></svg>
                            <span>Voice mode</span>
                        </button>
                    </div>
                </div>

                <textarea x-ref="composerInput" wire:model="input" rows="1" autofocus placeholder="Message Ddyuswaa..." aria-label="Message Ddyuswaa"
                    wire:loading.attr="readonly" wire:target="send,getReply,regenerate"
                    x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 160) + 'px'"
                    x-on:keydown.enter="
                        if (streaming || attachmentUploading) { $event.preventDefault(); return; }
                        if (! $event.shiftKey && ! $event.isComposing && $event.keyCode !== 229) {
                            $event.preventDefault();
                            if ($el.value.trim() !== '' || $el.form.dataset.hasAttachment === '1') {
                                stopDictation();
                                $el.form.requestSubmit();
                            }
                        }" x-on:scroll-bottom.window="$el.style.height = 'auto'"
                    class="max-h-40 min-h-9 flex-1 resize-none border-0 bg-transparent px-1 py-1.5 text-[15px] leading-6 text-stone-900 placeholder:text-stone-500 focus:ring-0 dark:text-stone-100 dark:placeholder:text-stone-400"></textarea>

                <input x-ref="imageFileInput" type="file" multiple accept="image/jpeg,image/png,image/webp" class="sr-only">
                <input x-ref="docFileInput" type="file" multiple accept="application/pdf,.txt,.md,.csv,.json" class="sr-only">

                <div class="mb-0.5 flex shrink-0 items-center gap-1">
                    <button type="button"
                        x-on:click="toggleDictation()"
                        :disabled="streaming || voiceModeActive"
                        :aria-pressed="dictating.toString()"
                        :aria-label="dictating ? 'Stop voice dictation' : 'Dictate message'"
                        :title="dictating ? 'Stop dictation' : 'Dictate'"
                        :class="dictating
                            ? 'bg-red-50 text-red-600 ring-2 ring-red-400/60 dark:bg-red-950/60 dark:text-red-300'
                            : 'text-stone-500 hover:bg-stone-100 dark:text-stone-300 dark:hover:bg-stone-800'"
                        class="inline-flex h-9 items-center justify-center gap-1.5 rounded-full px-2 text-xs font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 disabled:cursor-not-allowed disabled:opacity-50">
                        <span x-show="dictating" x-cloak class="h-2 w-2 animate-pulse rounded-full bg-red-500" aria-hidden="true"></span>
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="9" y="2" width="6" height="12" rx="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 10v2a7 7 0 0 0 14 0v-2m-7 9v3m-4 0h8"/></svg>
                        <span x-show="dictating" x-cloak>Listening</span>
                    </button>

                    <button type="submit" wire:loading.attr="disabled" wire:target="send,getReply,regenerate"
                        :disabled="streaming || attachmentUploading"
                        :title="attachmentUploading ? 'Wait for the upload to finish' : 'Send message'"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-stone-900 text-white transition hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 focus-visible:ring-offset-2 disabled:cursor-wait disabled:opacity-50 dark:bg-stone-100 dark:text-stone-900 dark:hover:bg-white dark:focus-visible:ring-offset-stone-950"
                        aria-label="Send message">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m-7 7 7-7 7 7" />
                        </svg>
                    </button>
                </div>
            </form>
            <p class="mt-2 text-center text-[11px] text-stone-500 dark:text-stone-400">AI can make mistakes. Check
                important information.</p>
        </div>
    </div>

    <div x-cloak x-show="artifactOpen" class="fixed inset-0 z-40" role="dialog" aria-modal="true" aria-label="Opened content">
        <div class="absolute inset-0 hidden bg-black/40 sm:block" x-on:click="closeArtifact()" aria-hidden="true"></div>
        <aside class="relative flex h-full w-full flex-col border-stone-200 bg-white shadow-2xl sm:ml-auto sm:w-[560px] sm:max-w-[90vw] sm:border-l dark:border-stone-800 dark:bg-stone-950">
            <header class="flex h-14 shrink-0 items-center justify-between gap-3 border-b border-stone-200 px-4 dark:border-stone-800">
                <div class="flex min-w-0 items-center gap-2">
                    <h2 class="truncate text-sm font-medium text-stone-800 dark:text-stone-100" x-text="artifactTitle">Code</h2>
                    <span x-show="artifactLanguage !== ''" class="shrink-0 rounded-md bg-stone-100 px-1.5 py-0.5 text-[11px] font-medium text-stone-600 dark:bg-stone-800 dark:text-stone-300" x-text="artifactLanguage"></span>
                </div>
                <button type="button" x-ref="artifactClose" x-on:click="closeArtifact()" aria-label="Close panel"
                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-stone-500 transition hover:bg-stone-100 hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:text-stone-400 dark:hover:bg-stone-800 dark:hover:text-stone-100">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" /></svg>
                </button>
            </header>
            <div class="flex flex-wrap items-center gap-2 border-b border-stone-200 px-4 py-2 dark:border-stone-800">
                <div class="flex gap-1 rounded-xl bg-stone-100 p-0.5 dark:bg-stone-800" role="tablist" aria-label="Panel view">
                    <button type="button" role="tab" :aria-selected="artifactTab === 'preview' ? 'true' : 'false'" x-on:click="artifactTab = 'preview'"
                        :class="artifactTab === 'preview' ? 'bg-white text-stone-900 shadow-sm dark:bg-stone-700 dark:text-stone-100' : 'text-stone-600 hover:text-stone-900 dark:text-stone-400 dark:hover:text-stone-100'"
                        class="rounded-[10px] px-3 py-1 text-xs font-medium transition">Preview</button>
                    <button type="button" role="tab" :aria-selected="artifactTab === 'code' ? 'true' : 'false'" x-on:click="artifactTab = 'code'"
                        :class="artifactTab === 'code' ? 'bg-white text-stone-900 shadow-sm dark:bg-stone-700 dark:text-stone-100' : 'text-stone-600 hover:text-stone-900 dark:text-stone-400 dark:hover:text-stone-100'"
                        class="rounded-[10px] px-3 py-1 text-xs font-medium transition">Code</button>
                </div>
                <div class="ml-auto flex items-center gap-1">
                    <button type="button" x-on:click="copyArtifact()"
                        class="rounded-lg px-2.5 py-1 text-xs font-medium text-stone-600 transition hover:bg-stone-100 hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:text-stone-300 dark:hover:bg-stone-800 dark:hover:text-white">
                        <span x-text="artifactCopied ? 'Copied' : 'Copy'">Copy</span>
                    </button>
                    <button type="button" x-on:click="downloadArtifact()"
                        class="rounded-lg px-2.5 py-1 text-xs font-medium text-stone-600 transition hover:bg-stone-100 hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:text-stone-300 dark:hover:bg-stone-800 dark:hover:text-white">Download</button>
                </div>
            </div>
            <div class="min-h-0 flex-1 overflow-auto">
                <div x-show="artifactTab === 'code'" class="h-full">
                    <pre class="h-full overflow-auto bg-[#292524] p-4 text-[13px] leading-6 text-stone-100"><code x-text="artifactCode"></code></pre>
                </div>
                <div x-show="artifactTab === 'preview'" class="h-full">
                    <iframe x-show="artifactKind === 'html'" x-ref="artifactFrame" sandbox="allow-scripts" referrerpolicy="no-referrer" title="HTML preview" class="h-full min-h-[60vh] w-full border-0 bg-white"
                        x-effect="$el.srcdoc = (artifactOpen && artifactTab === 'preview' && artifactKind === 'html') ? artifactCode : ''"></iframe>
                    <div x-show="artifactKind === 'document'" x-html="artifactPreviewHtml"
                        class="md mx-auto max-w-2xl px-5 py-6 text-[15px] leading-7 text-stone-800 dark:text-stone-200"></div>
                    <div x-show="artifactKind === 'code'" class="h-full">
                        <pre class="h-full overflow-auto bg-[#292524] p-4 text-[13px] leading-6 text-stone-100"><code x-text="artifactCode"></code></pre>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</section>
