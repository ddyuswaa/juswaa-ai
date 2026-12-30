<section class="flex h-full min-h-0 flex-col"
    x-data="{
        streaming: false,
        streamController: null,
        streamText: '',
        streamError: null,
        attachmentClientError: '',
        voicePreparing: false,
        voiceRecording: false,
        voiceUploading: false,
        voiceClientError: '',
        voiceRecorder: null,
        voiceStream: null,
        voiceChunks: [],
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
        streamUrl: '{{ route('chats.stream', $conversation) }}',
        validateAttachment(event) {
            const file = event.target.files?.[0];
            if (!file) { return; }

            const allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'txt', 'md', 'csv', 'json'];
            const extension = file.name.split('.').pop().toLowerCase();

            if (file.size > 5 * 1024 * 1024) {
                this.attachmentClientError = 'This file is too large. The maximum size is 5 MB.';
            } else if (!allowedExtensions.includes(extension)) {
                this.attachmentClientError = 'This file type is not supported. Choose a JPG, PNG, WEBP image, PDF, TXT, MD, CSV, or JSON file.';
            } else {
                this.attachmentClientError = '';
                return;
            }

            event.target.value = '';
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
                this.recordingSeconds = 0;
                const mimeTypes = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg;codecs=opus', 'audio/ogg'];
                const mimeType = mimeTypes.find((type) => MediaRecorder.isTypeSupported(type));
                this.voiceRecorder = mimeType
                    ? new MediaRecorder(stream, { mimeType })
                    : new MediaRecorder(stream);

                this.voiceRecorder.addEventListener('dataavailable', (event) => {
                    if (event.data.size > 0) {
                        this.voiceChunks.push(event.data);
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

                    const blobType = this.voiceRecorder?.mimeType || 'audio/webm';
                    const recording = new Blob(this.voiceChunks, { type: blobType });
                    this.voiceChunks = [];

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

            const mimeType = this.recordedVoice.type.split(';')[0] || 'audio/webm';
            const extensions = {
                'audio/webm': 'webm',
                'video/webm': 'webm',
                'audio/ogg': 'ogg',
                'audio/mp4': 'm4a',
                'video/mp4': 'm4a',
                'audio/x-m4a': 'm4a',
                'audio/mpeg': 'mp3',
                'audio/aac': 'm4a',
                'audio/wav': 'wav',
                'audio/x-wav': 'wav',
                'audio/wave': 'wav',
            };
            const extension = extensions[mimeType];

            if (!extension) {
                this.voiceClientError = 'This audio format is not supported. Record the message again in a supported browser.';
                return;
            }

            const file = new File([this.recordedVoice], `voice-message.${extension}`, { type: mimeType });
            this.voiceUploading = true;
            this.voiceClientError = '';

            this.$wire.upload('voiceAttachment', file, async () => {
                try {
                    const sent = await this.$wire.$call('sendVoiceMessage');
                    if (sent === true) {
                        this.recordedVoice = null;
                    }
                } catch (error) {
                    this.voiceClientError = error?.message || 'The voice message was uploaded, but could not be saved. Please retry.';
                } finally {
                    this.voiceUploading = false;
                }
            }, () => {
                this.voiceClientError = 'The server returned an invalid upload response. Its PHP upload limit may be too low, or the upload service may be unavailable. Please retry.';
                this.voiceUploading = false;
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
                        if (payload.text) { this.streamText += payload.text; }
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
                setTimeout(() => window.scrollTo(0, document.documentElement.scrollHeight), 50);
            }
        },
        stopStream() {
            this.streamController?.abort();
            this.streamText = '';
            this.streamError = 'Generation stopped. You can try again when ready.';
            if (this.voiceModeActive) {
                this.startVoiceListening();
            }
        }
    }"
    x-init="$nextTick(() => window.scrollTo(0, document.documentElement.scrollHeight))"
    x-on:change.capture="if ($event.target.matches('input[type=file]')) validateAttachment($event)"
    x-on:message-sent.window="$nextTick(() => startStream())"
    x-on:stream-finished.window="finishVoiceReply()"
    x-on:scroll-bottom.window="$nextTick(() => window.scrollTo({ top: document.documentElement.scrollHeight, behavior: 'smooth' }))">
    <header
        class="sticky top-0 z-10 flex h-16 shrink-0 items-center justify-between gap-3 border-b border-stone-100 bg-white/90 px-4 pl-16 backdrop-blur md:px-8 dark:border-stone-800 dark:bg-stone-950/90">
        <span class="w-10 shrink-0 md:hidden" aria-hidden="true"></span>
        <h1 class="max-w-xl truncate text-center text-sm font-medium text-stone-700 dark:text-stone-200">{{ $conversation->title }}</h1>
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
    </style>

    <div class="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6 px-5 pb-8 pt-8 sm:px-8" aria-live="polite">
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
        @foreach ($messages as $message)
            <div wire:key="m-{{ $message->id }}"
                class="flex {{ $message->role === 'user' ? 'justify-end' : 'justify-start' }}">
                @if ($message->role === 'user')
                    <div
                        class="max-w-[85%] break-words rounded-2xl rounded-br-md bg-stone-900 px-4 py-2.5 text-[15px] leading-6 text-white sm:max-w-[80%] dark:bg-stone-100 dark:text-stone-900">
                        @if ($message->image_path)
                            @if ($message->isAudioAttachment())
                                <audio controls preload="metadata" class="mb-2 block max-w-full" aria-label="Voice message audio player"
                                    src="{{ route('chats.messages.image', [$conversation, $message]) }}"></audio>
                            @elseif ($message->isDocumentAttachment())
                                <a href="{{ route('chats.messages.image', [$conversation, $message]) }}" target="_blank" rel="noopener"
                                    class="mb-2 flex max-w-full items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-3 py-2 text-sm font-medium text-white transition hover:bg-white/20 dark:border-stone-900/15 dark:bg-stone-900/5 dark:text-stone-900 dark:hover:bg-stone-900/10">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/15 text-[10px] font-semibold tracking-wide dark:bg-stone-900/10">{{ strtoupper(pathinfo($message->attachment_name ?? 'file', PATHINFO_EXTENSION) ?: 'FILE') }}</span>
                                    <span class="truncate">{{ $message->attachment_name ?? 'Document' }}</span>
                                </a>
                            @else
                                <img src="{{ route('chats.messages.image', [$conversation, $message]) }}" alt="Image attached to message" class="mb-2 max-h-80 max-w-full rounded-xl object-contain">
                            @endif
                        @endif
                        {!! nl2br(e($message->content)) !!}
                    </div>
                @else
                    <div class="group flex w-full gap-3" x-data="{ copied: false }">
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

    <div
        class="sticky bottom-0 bg-gradient-to-t from-white via-white to-white/0 px-4 pb-5 pt-3 sm:px-8 dark:from-stone-950 dark:via-stone-950 dark:to-stone-950/0">
        <div class="mx-auto max-w-3xl">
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
            @error('attachment')
                <p role="alert" class="mb-3 rounded-xl bg-amber-50 px-4 py-2.5 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-200">{{ $message }}</p>
            @enderror
            @error('voiceAttachment')
                <p role="alert" class="mb-3 rounded-xl bg-amber-50 px-4 py-2.5 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-200">{{ $message }}</p>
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
            @if ($attachment && ! $attachment->isPreviewable())
                <div class="mb-3 flex items-center gap-3 rounded-xl border border-stone-200 p-2 dark:border-stone-700">
                    <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-lg bg-stone-100 text-xs font-semibold tracking-wide text-stone-600 dark:bg-stone-800 dark:text-stone-300">{{ strtoupper(pathinfo($attachment->getClientOriginalName(), PATHINFO_EXTENSION) ?: 'FILE') }}</span>
                    <span class="min-w-0 flex-1 truncate text-sm text-stone-600 dark:text-stone-300">{{ $attachment->getClientOriginalName() }}</span>
                    <button type="button" wire:click="$set('attachment', null)" class="rounded-lg px-2 py-1 text-xs text-stone-500 hover:bg-stone-100 dark:hover:bg-stone-800">Remove</button>
                </div>
            @endif
            <form wire:submit="send"
                class="flex items-end gap-3 rounded-3xl border border-stone-200 bg-white p-3 shadow-[0_8px_30px_rgba(0,0,0,0.07)] transition focus-within:border-stone-300 dark:border-stone-700 dark:bg-stone-900 dark:focus-within:border-stone-600">
                @if ($attachment && $attachment->isPreviewable())
                    <div class="relative mb-0.5 ml-1 shrink-0">
                        <img src="{{ $attachment->temporaryUrl() }}" alt="Selected image preview" class="h-12 w-12 rounded-xl object-cover ring-1 ring-stone-200 dark:ring-stone-700">
                        <button type="button" wire:click="$set('attachment', null)" aria-label="Remove selected image" title="Remove image"
                            class="absolute -right-2 -top-2 flex h-5 w-5 items-center justify-center rounded-full bg-stone-700 text-xs leading-none text-white shadow-sm transition hover:bg-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 dark:bg-stone-200 dark:text-stone-900 dark:hover:bg-white">&times;</button>
                    </div>
                @endif
                <textarea wire:model="input" rows="1" autofocus placeholder="Message Ddyuswaa..." aria-label="Message Ddyuswaa"
                    wire:loading.attr="readonly" wire:target="send,getReply,regenerate" x-data
                    x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 160) + 'px'"
                    x-on:keydown.enter="
                        if (streaming) { $event.preventDefault(); return; }
                        if (! $event.shiftKey && ! $event.isComposing && $event.keyCode !== 229) {
                            $event.preventDefault();
                            if ($el.value.trim() !== '') $el.form.requestSubmit();
                        }" x-on:scroll-bottom.window="$el.style.height = 'auto'"
                    class="max-h-40 min-h-11 flex-1 resize-none border-0 bg-transparent px-2 py-2.5 text-[15px] leading-6 text-stone-900 placeholder:text-stone-500 focus:ring-0 dark:text-stone-100 dark:placeholder:text-stone-400"></textarea>
                <div class="flex shrink-0 items-center gap-1">
                    <button type="button" x-show="!voicePreparing && !voiceRecording && !recordedVoice && !voiceUploading" x-on:click="startVoiceRecording()" :disabled="streaming || voiceModeActive"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-full text-stone-500 transition hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 disabled:cursor-not-allowed disabled:opacity-50 dark:text-stone-300 dark:hover:bg-stone-800" aria-label="Record voice message" title="Record voice message">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="9" y="2" width="6" height="12" rx="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 10v2a7 7 0 0 0 14 0v-2m-7 9v3m-4 0h8"/></svg>
                    </button>
                    <button type="button" x-show="!voiceModeActive" x-on:click="startVoiceMode()" :disabled="streaming || voicePreparing || voiceRecording || recordedVoice || voiceUploading"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-full text-stone-500 transition hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 disabled:cursor-not-allowed disabled:opacity-50 dark:text-stone-300 dark:hover:bg-stone-800" aria-label="Start voice mode" title="Voice mode">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18m-4-14v10m8-10v10M4 9v6m16-6v6"/></svg>
                    </button>
                    <label class="inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded-full text-stone-500 transition hover:bg-stone-100 focus-within:ring-2 focus-within:ring-stone-400 dark:text-stone-300 dark:hover:bg-stone-800" aria-label="Add image" title="Add image">
                        <input type="file" wire:model="attachment" accept="image/jpeg,image/png,image/webp" class="sr-only">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path stroke-linecap="round" stroke-linejoin="round" d="m21 15-5-5L5 21"/></svg>
                    </label>
                    <label class="inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded-full text-stone-500 transition hover:bg-stone-100 focus-within:ring-2 focus-within:ring-stone-400 dark:text-stone-300 dark:hover:bg-stone-800" aria-label="Add file" title="Add file">
                        <input type="file" wire:model="attachment" accept="application/pdf,.txt,.md,.csv,.json" class="sr-only">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 13h8M8 17h8"/></svg>
                    </label>
                </div>
                <button type="submit" wire:loading.attr="disabled" wire:target="send,getReply,regenerate"
                    :disabled="streaming"
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-stone-900 text-white transition hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 focus-visible:ring-offset-2 disabled:cursor-wait disabled:opacity-50 dark:bg-stone-100 dark:text-stone-900 dark:hover:bg-white dark:focus-visible:ring-offset-stone-950"
                    aria-label="Send message">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m-7 7 7-7 7 7" />
                    </svg>
                </button>
            </form>
            <p class="mt-2 text-center text-[11px] text-stone-500 dark:text-stone-400">AI can make mistakes. Check
                important information.</p>
        </div>
    </div>
</section>
