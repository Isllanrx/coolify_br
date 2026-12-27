<div wire:init="loadFiles" x-on:open-file-download.window="window.location.href = $event.detail.url">
    @if (count($pendingDownloads) > 0)
        <div wire:poll.3s="checkDownloads" class="hidden"></div>
    @endif
    <x-slot:title>
        {{ data_get_str($resource, 'name')->limit(10) }} > {{ __('common.files') }} | Coolify
    </x-slot>

    @if ($type === 'application')
        <livewire:project.application.heading :application="$resource" wire:key="application-heading-files" />
    @elseif ($type === 'service')
        <livewire:project.service.heading :service="$resource" :parameters="$parameters" title="{{ __('common.files') }}" />
    @else
        <livewire:project.database.heading :database="$resource" />
    @endif

    {{-- Standard resource settings workspace (matches Logs/Configuration) so the
         heading spacing and sidebar behave identically to every other page. --}}
    <section class="application-settings-workspace mt-4 w-full max-w-none lg:mt-0"
        x-data="{
            busy: null,
            {{-- Show a label for the running action over the listing. The short
                 delay skips the overlay for fast requests. --}}
            run(label, action) {
                const timer = setTimeout(() => this.busy = label, 150);
                {{-- Start the action now: callers clear their inputs right after run(). --}}
                return new Promise((resolve) => resolve(action())).catch(() => {}).finally(() => {
                    clearTimeout(timer);
                    this.busy = null;
                });
            },
            uploadFile(file) {
                return this.run(@js(__('project.uploading_file')), () => new Promise((resolve, reject) => {
                    this.$wire.upload('upload', file, () => this.$wire.uploadFile().then(resolve, reject), reject);
                }));
            },
        }">
        <div class="grid min-w-0 gap-8 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
            @if ($type === 'application')
                <x-application.configuration-sidebar :application="$resource"
                    current-route="project.application.files" />
            @elseif ($type === 'service')
                <x-service.configuration-sidebar :service="$resource"
                    current-route="project.service.files" />
            @else
                <x-database.configuration-sidebar :database="$resource"
                    current-route="project.database.files" />
            @endif

            <div class="min-w-0">
    <x-application.settings-section :title="__('common.files')"
        :helper="__('project.browse_and_manage_files_inside_the')" :flush="true">

        <x-slot:badges>
            @if ($containerRunning && $filesLoaded && count($availableContainers) > 1)
                <div class="-my-0.5 w-full sm:w-72" wire:key="file-browser-container-{{ $container }}"
                    x-data="{ selected: @js($container) }"
                    x-init="$watch('selected', (name) => run(@js(__('project.loading_files')), () => $wire.selectContainer(name)))">
                    <x-forms.listbox id="file-browser-container" :wire="false" x-model="selected" searchable portal
                        :searchPlaceholder="__('project.search_containers')"
                        :options="collect($availableContainers)->map(fn ($name) => ['value' => $name, 'label' => $name])->all()" />
                </div>
            @endif
        </x-slot:badges>

        <x-slot:actions>
            <x-experimental-badge />
            @if ($containerRunning && $filesLoaded && ! $shellUnavailable)
                <input type="file" class="hidden" x-ref="uploadInput"
                    @change="if ($event.target.files.length) { uploadFile($event.target.files[0]); $event.target.value = '' }" />
                <x-forms.button type="button" :title="__('project.upload_a_file_to_this_folder')" canGate="canAccessTerminal" :canResource="$resource"
                    wire:target="uploadFile" @click="$refs.uploadInput.click()">
                    {{ __('project.upload') }}
                </x-forms.button>

                <div x-data="{ creationMenuOpen: false }" @keydown.escape.window="creationMenuOpen = false">
                    <x-forms.button type="button" x-ref="newTrigger"
                        @click="creationMenuOpen = !creationMenuOpen" x-bind:aria-expanded="creationMenuOpen"
                        canGate="canAccessTerminal" :canResource="$resource">
                        {{ __('common.new_2') }}
                        <x-reicon name="chevron-down" class="size-3.5" />
                    </x-forms.button>
                    <template x-teleport="body">
                        <div x-show="creationMenuOpen" x-cloak x-transition.opacity.duration.120ms
                            x-anchor.bottom-end.fixed.offset.4="$refs.newTrigger"
                            @click.outside="creationMenuOpen = false"
                            class="listbox-panel min-w-36! w-36! z-50!">
                            <x-modal-input :title="__('project.new_file')">
                                <x-slot:content>
                                    <button type="button" class="listbox-option" @click="creationMenuOpen = false">
                                        <x-reicon name="file" class="size-3.5 shrink-0" />
                                        <span class="flex-1 text-left">{{ __('project.new_file') }}</span>
                                    </button>
                                </x-slot:content>
                                <form x-data="{ name: '' }"
                                    @submit.prevent="run(@js(__('project.creating_file')), () => $wire.createFile(name)); name=''; $dispatch('close-modal')"
                                    class="flex flex-col gap-4">
                                    <x-forms.input id="newFileName" :label="__('project.file_name')" x-model="name"
                                        placeholder="config.yml" required />
                                    <div class="flex justify-end">
                                        <x-forms.button type="submit" isHighlighted canGate="canAccessTerminal" :canResource="$resource">{{ __('project.create_file') }}</x-forms.button>
                                    </div>
                                </form>
                            </x-modal-input>

                            <x-modal-input :title="__('project.new_folder')">
                                <x-slot:content>
                                    <button type="button" class="listbox-option" @click="creationMenuOpen = false">
                                        <x-reicon name="folder" class="size-3.5 shrink-0" />
                                        <span class="flex-1 text-left">{{ __('project.new_folder') }}</span>
                                    </button>
                                </x-slot:content>
                                <form x-data="{ name: '' }"
                                    @submit.prevent="run(@js(__('project.creating_folder')), () => $wire.createDirectory(name)); name=''; $dispatch('close-modal')"
                                    class="flex flex-col gap-4">
                                    <x-forms.input id="newFolderName" :label="__('project.folder_name')" x-model="name"
                                        placeholder="plugins" required />
                                    <div class="flex justify-end">
                                        <x-forms.button type="submit" isHighlighted canGate="canAccessTerminal" :canResource="$resource">{{ __('project.create_folder') }}</x-forms.button>
                                    </div>
                                </form>
                            </x-modal-input>
                        </div>
                    </template>
                </div>

                <x-forms.button type="button" @click="run({{ \Illuminate\Support\Js::from(__('project.loading_files')) }}, () => $wire.refresh())" :title="__('project.refresh_this_folder')">
                    {{ __('common.refresh') }}
                </x-forms.button>
            @elseif (! $filesLoaded && ! $loadFailed)
                {{-- Disabled placeholders keep the header at its loaded height. --}}
                <x-forms.button type="button" disabled>{{ __('project.upload') }}</x-forms.button>
                <x-forms.button type="button" disabled>
                    {{ __('common.new_2') }}
                    <x-reicon name="chevron-down" class="size-3.5" />
                </x-forms.button>
                <x-forms.button type="button" disabled>{{ __('common.refresh') }}</x-forms.button>
            @endif
        </x-slot:actions>

        @if ($loadFailed)
            <x-empty :title="__('project.could_not_load_files')" :description="__('project.check_the_server_connection_and_try')" />
            <div class="flex justify-center pb-4">
                <x-forms.button wire:click="loadFiles">{{ __('project.retry') }}</x-forms.button>
            </div>
        @elseif (! $filesLoaded)
            <div class="flex justify-center py-12">
                <x-loading :text="__('project.loading_files')" />
            </div>
        @elseif (! $containerRunning)
            <x-empty :title="__('project.container_is_not_running')"
                :description="__('project.start_the_container_to_browse_its')">
                <x-slot:icon>
                    <x-reicon name="folder" class="size-8" />
                </x-slot:icon>
            </x-empty>
        @elseif ($shellUnavailable)
            <x-empty :title="__('project.file_browser_is_not_available')"
                :description="__('project.coolify_cannot_open_the_files_of', ['helperError' => $helperError])">
                <x-slot:icon>
                    <x-reicon name="folder" class="size-8" />
                </x-slot:icon>
            </x-empty>
        @else
            {{-- Keep the current listing visible while an action runs: blur it
                 and show the action label (from run()) on top of it. --}}
            <div class="relative">
            <div x-show="busy" x-cloak class="absolute inset-0 z-10">
                <div class="flex h-full items-start justify-center">
                    <div class="sticky top-[40vh] mt-12 inline-flex items-center gap-2 rounded-md bg-white px-3 py-1.5 text-[13px] text-neutral-500 shadow-sm ring-1 ring-black/5 dark:bg-coolgray-100 dark:text-fg-dim dark:ring-white/10">
                        <x-loading />
                        <span x-text="busy"></span>
                    </div>
                </div>
            </div>
            <div x-bind:class="busy && 'pointer-events-none select-none blur-[2px] opacity-60'"
                class="transition-[filter,opacity] duration-150 motion-reduce:transition-none">
            {{-- Breadcrumb. The root crumb renders as "/" and doubles as the
                 first separator, so we only draw a slash between named segments
                 (index >= 2) - avoids the "/ /" duplicate. --}}
            <div class="flex flex-wrap items-center px-4 py-2.5 text-sm">
                @foreach ($this->breadcrumbs() as $crumb)
                    @if ($loop->index > 1)
                        <span class="text-coollabs-subtle">/</span>
                    @endif
                    <button type="button" x-on:click="run(@js(__('project.loading_files')), () => $wire.goTo(@js($crumb['path'])))"
                        @class([
                            'text-current font-medium cursor-default' => $loop->last,
                            'cursor-pointer text-coollabs-subtle underline-offset-4 hover:text-current hover:underline' => ! $loop->last,
                        ])>
                        {{ $crumb['label'] }}
                    </button>
                @endforeach
            </div>

            {{-- Drag-and-drop file list --}}
            <div x-data="{ dragging: false }"
                @dragover.prevent="dragging = true"
                @dragleave.prevent="dragging = false"
                @drop.prevent="dragging = false; if ($event.dataTransfer.files.length) { uploadFile($event.dataTransfer.files[0]) }"
                :class="dragging ? 'ring-2 ring-coollabs/40 dark:ring-white/30' : ''"
                class="transition-[box-shadow] duration-150 ease-out motion-reduce:transition-none">
                @if (count($entries) === 0)
                    <x-empty size="sm" :title="__('project.this_folder_is_empty')"
                        :description="__('project.upload_a_file_to_get_started')">
                        <x-slot:icon>
                            <x-reicon name="folder" class="size-8" />
                        </x-slot:icon>
                    </x-empty>
                @else
                    <div class="data-table w-full">
                        <div class="data-table-header file-table-grid">
                            <span></span>
                            <span>{{ __('common.name') }}</span>
                            <span>{{ __('project.perms') }}</span>
                            <span>{{ __('common.owner') }}</span>
                            <span>{{ __('project.group') }}</span>
                            <span class="text-right">{{ __('common.size') }}</span>
                            <span>{{ __('project.modified') }}</span>
                            <span class="text-right">{{ __('common.actions') }}</span>
                        </div>
                        @foreach ($entries as $entry)
                            <div wire:key="entry-{{ $entry['name'] }}" class="data-table-row file-table-grid">
                                <div class="flex items-center">
                                    <x-reicon :name="$entry['type'] === 'dir' ? 'folder-filled' : 'file'"
                                        class="size-4 {{ $entry['type'] === 'dir' ? 'text-coollabs dark:text-neutral-200' : 'text-coollabs-subtle opacity-70' }}" />
                                </div>
                                <div class="min-w-0">
                                    @if ($entry['type'] === 'dir')
                                        <button type="button" x-on:click="run(@js(__('project.loading_files')), () => $wire.open(@js($entry['name'])))"
                                            class="block w-full cursor-pointer truncate text-left font-medium hover:text-coollabs hover:underline dark:hover:text-white">{{ $entry['name'] }}</button>
                                    @else
                                        <span class="block truncate">{{ $entry['name'] }}</span>
                                    @endif
                                </div>
                                {{-- Permissions (click to chmod) --}}
                                <div class="min-w-0">
                                    <x-modal-input :title="__('project.change_permissions')">
                                        <x-slot:content>
                                            <button type="button" title="{{ __('project.edit_permissions') }}"
                                                class="cursor-pointer rounded-md px-1.5 py-0.5 font-mono text-xs text-coollabs-subtle hover:bg-black/5 hover:text-current dark:hover:bg-white/[0.06]">
                                                {{ $entry['perms'] ?: '-' }}
                                            </button>
                                        </x-slot:content>
                                        <form x-data="{ mode: @js($entry['perms']) }"
                                            @submit.prevent="run(@js(__('project.updating_permissions')), () => $wire.chmodEntry(@js($entry['name']), mode)); $dispatch('close-modal')"
                                            class="flex flex-col gap-4">
                                            <p class="text-sm text-coollabs-subtle">
                                                {{ __('project.set_the_octal_permission_mode_for') }}
                                                <span class="font-medium">{{ $entry['name'] }}</span>.
                                            </p>
                                            <x-forms.input id="chmodMode-{{ $loop->index }}" :label="__('project.octal_mode')"
                                                x-model="mode" placeholder="644" required />
                                            <div class="flex justify-end">
                                                <x-forms.button type="submit" isHighlighted canGate="canAccessTerminal" :canResource="$resource">{{ __('project.apply') }}</x-forms.button>
                                            </div>
                                        </form>
                                    </x-modal-input>
                                </div>
                                <div class="min-w-0 truncate text-coollabs-subtle">
                                    {{ $entry['owner'] ?: '-' }}
                                </div>
                                <div class="min-w-0 truncate text-coollabs-subtle">
                                    {{ $entry['group'] ?: '-' }}
                                </div>
                                <div class="text-right text-coollabs-subtle tabular-nums">
                                    {{ $entry['type'] === 'dir' ? '-' : formatBytes($entry['size']) }}
                                </div>
                                <div class="text-coollabs-subtle tabular-nums">
                                    {{ $entry['mtime'] ? \Illuminate\Support\Carbon::createFromTimestamp($entry['mtime'])->toDateTimeString() : '-' }}
                                </div>
                                {{-- The entry name lives in this row's x-data as a JS
                                     string so the menu can call $wire.* with it directly -
                                     passing @js() through a component attribute
                                     double-encodes the quotes and breaks the handler. --}}
                                <div class="flex items-center justify-end"
                                    x-data="{ name: @js($entry['name']), isDir: @js($entry['type'] === 'dir') }">
                                    <x-table.row-actions :label="__('project.file_actions')">
                                        @if ($entry['type'] !== 'dir')
                                            <x-table.row-action
                                                x-on:click="run('Opening file...', () => $wire.openEditor(name))">
                                                {{ __('common.edit') }}
                                            </x-table.row-action>
                                        @endif
                                        <x-table.row-action
                                            x-on:click="run(isDir ? 'Preparing folder download...' : 'Preparing file download...', () => $wire.download(name))">
                                            {{ __('project.download') }}
                                        </x-table.row-action>
                                        <x-modal-input :title="__('common.rename')">
                                            <x-slot:content>
                                                <x-table.row-action>{{ __('common.rename') }}</x-table.row-action>
                                            </x-slot:content>
                                            <form x-data="{ newName: @js($entry['name']) }"
                                                @submit.prevent="run(@js(__('project.renaming')), () => $wire.renameEntry(name, newName)); $dispatch('close-modal')"
                                                class="flex flex-col gap-4">
                                                <x-forms.input id="renameName-{{ $loop->index }}"
                                                    :label="__('project.new_name')" x-model="newName" required />
                                                <div class="flex justify-end">
                                                    <x-forms.button type="submit" isHighlighted canGate="canAccessTerminal" :canResource="$resource">{{ __('common.rename') }}</x-forms.button>
                                                </div>
                                            </form>
                                        </x-modal-input>
                                        <x-slot:danger>
                                            <x-modal-input :title="__('project.delete_this_item')">
                                                <x-slot:content>
                                                    <x-table.row-action>{{ __('common.delete') }}</x-table.row-action>
                                                </x-slot:content>
                                                <div class="flex flex-col gap-4">
                                                    <p class="text-sm text-coollabs-subtle">
                                                        {{ __('project.this_permanently_deletes') }}
                                                        <span class="font-medium">{{ $entry['name'] }}</span>
                                                        {{ __('project.inside_the_container_this_cannot_be') }}
                                                    </p>
                                                    <div class="flex justify-end">
                                                        <x-forms.button isError type="button" canGate="canAccessTerminal" :canResource="$resource"
                                                            x-on:click="run(isDir ? {{ \Illuminate\Support\Js::from(__('project.deleting_folder')) }} : {{ \Illuminate\Support\Js::from(__('project.deleting_file')) }}, () => $wire.deleteEntry(name)); $dispatch('close-modal')">{{ __('common.delete') }}</x-forms.button>
                                                    </div>
                                                </div>
                                            </x-modal-input>
                                        </x-slot:danger>
                                    </x-table.row-actions>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            </div>
            </div>

            {{-- Editor modal (opens when a text file is loaded) --}}
            <x-modal-input :title="__('project.edit_file')" :wireOpen="'editorOpen'" :content="true" wireIgnore="false" isLarge>
                <x-slot:content>
                    <span class="hidden"></span>
                </x-slot:content>
                <form @submit.prevent="run(@js(__('project.saving_file')), () => $wire.saveEditor())" class="flex flex-col gap-4">
                    <div class="flex items-center justify-between gap-2">
                        <p class="truncate font-mono text-xs text-coollabs-subtle">{{ $editingPath }}</p>
                        @if ($editorLanguage)
                            <span class="shrink-0 rounded-md bg-coollabs/10 px-1.5 py-0.5 font-mono text-[11px] text-coollabs dark:bg-white/[0.08] dark:text-neutral-200">{{ $editorLanguage }}</span>
                        @endif
                    </div>
                    {{-- Monaco editor, kept mounted across opens (wire:ignore) and
                         preloaded on page init so the first Edit click is instant.
                         openEditor dispatches load-file-editor with the content and
                         Monaco language id; we setValue + setModelLanguage without
                         recreating, so highlighting applies and there is no flash.
                         Inline Alpine (like x-forms.monaco-editor) means this works
                         without a JS rebuild. --}}
                    <div wire:ignore class="min-w-0" x-init="loadMonaco()"
                        x-on:load-file-editor.window="load($event.detail)"
                        x-data="{
                            vs: '/js/monaco-editor-0.52.2/min/vs',
                            base: '/js/monaco-editor-0.52.2/min',
                            isDark() {
                                return document.documentElement.classList.contains('dark') || localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches);
                            },
                            loadMonaco() {
                                if (window.__fileEditorMonaco) return window.__fileEditorMonaco;
                                const vs = this.vs, base = this.base;
                                window.__fileEditorMonaco = new Promise((resolve, reject) => {
                                    const boot = () => {
                                        window.require.config({ paths: { vs } });
                                        const proxy = URL.createObjectURL(new Blob([`self.MonacoEnvironment={baseUrl:'${window.location.origin}${base}'};importScripts('${window.location.origin}${vs}/base/worker/workerMain.js');`], { type: 'text/javascript' }));
                                        window.MonacoEnvironment = { getWorkerUrl: () => proxy };
                                        window.require(['vs/editor/editor.main'], () => resolve(window.monaco));
                                    };
                                    if (typeof window.require !== 'undefined' && window.require.config) { boot(); return; }
                                    const s = document.createElement('script');
                                    s.src = `${vs}/loader.js`; s.onload = boot; s.onerror = reject;
                                    document.head.appendChild(s);
                                });
                                return window.__fileEditorMonaco;
                            },
                            ensureTheme(monaco) {
                                if (window.__fileEditorThemeDefined) return;
                                monaco.editor.defineTheme('coolify-dark', { base: 'vs-dark', inherit: true, rules: [], colors: { 'editor.background': '#0b0b0c', 'editorGutter.background': '#0b0b0c', 'minimap.background': '#0b0b0c' } });
                                window.__fileEditorThemeDefined = true;
                            },
                            async load(detail) {
                                const monaco = await this.loadMonaco();
                                this.ensureTheme(monaco);
                                const el = this.$refs.editor;
                                const wire = this.$wire;
                                const content = (detail && detail.content) || '';
                                const language = (detail && detail.language) || 'plaintext';
                                // Keep the Monaco instance on the DOM node, NOT in
                                // Alpine reactive state - proxying its huge object
                                // graph would hang and crash the tab.
                                if (!el._monacoEditor) {
                                    const editor = monaco.editor.create(el, { value: content, language, theme: this.isDark() ? 'coolify-dark' : 'vs', automaticLayout: true, minimap: { enabled: false }, fontSize: 14, lineNumbersMinChars: 3, scrollBeyondLastLine: false, renderLineHighlight: 'all', padding: { top: 12, bottom: 12 }, scrollbar: { verticalScrollbarSize: 8, horizontalScrollbarSize: 8, useShadows: false } });
                                    el._monacoEditor = editor;
                                    editor.onDidChangeModelContent(() => { wire.set('editorContent', editor.getValue(), false); });
                                    new MutationObserver(() => monaco.editor.setTheme(this.isDark() ? 'coolify-dark' : 'vs')).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
                                } else {
                                    const model = el._monacoEditor.getModel();
                                    model.setValue(content);
                                    monaco.editor.setModelLanguage(model, language);
                                }
                                const editor = el._monacoEditor;
                                this.$nextTick(() => { editor.layout(); setTimeout(() => editor.focus(), 40); });
                            }
                        }">
                        <div x-ref="editor" class="file-editor-monaco"></div>
                    </div>
                    <div class="flex justify-end gap-2">
                        <x-forms.button type="button" wire:click="closeEditor"
                            @click="$dispatch('close-modal')">{{ __('common.cancel') }}</x-forms.button>
                        <x-forms.button type="submit" isHighlighted
                            @click="$dispatch('close-modal')">{{ __('common.save_changes_2') }}</x-forms.button>
                    </div>
                </form>
            </x-modal-input>
        @endif
    </x-application.settings-section>
            </div>
        </div>
    </section>
</div>
