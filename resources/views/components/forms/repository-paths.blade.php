@props([
    'base',
    'file' => null,
    'fileLabel' => null,
    'defaultFile' => null,
    'compose' => false,
    'disabled' => 'false',
])

<div wire:key="repository-paths-{{ $file }}" {{ $attributes->class('grid gap-4') }} x-data="{
    base: $wire.entangle('{{ $base }}'),
    file: {{ $file ? "\$wire.entangle('{$file}')" : 'null' }},
    normalize(path) {
        path = (path ?? '').trim().replace(/\/+$/, '');
        return path === '' || path.startsWith('/') ? path : '/' + path;
    },
    get directory() {
        return this.normalize(this.base);
    },
    get location() {
        return this.normalize(this.file) || '{{ $defaultFile }}';
    },
    get repeatsBase() {
        return this.directory !== '' && this.location.startsWith(this.directory + '/');
    },
    get suggestion() {
        return this.location.slice(this.directory.length);
    },
    get fileDirectory() {
        return this.location.slice(0, this.location.lastIndexOf('/'));
    },
    get composeInSubdirectory() {
        return this.fileDirectory !== '' && !this.repeatsBase;
    },
    useFileDirectoryAsBase() {
        const fileDirectory = this.fileDirectory;
        this.file = this.location.slice(fileDirectory.length);
        this.base = this.directory + fileDirectory;
    },
}">
    <x-forms.input :label="__('common.base_directory')" placeholder="/"
        :helper="__('common.repository_directory_used_as_the_build')" x-model="base"
        x-bind:disabled="{{ $disabled }}" @blur="base = directory || '/'" />
    @if ($file)
        <x-forms.input :label="$fileLabel" :placeholder="$defaultFile" :helper="__('common.path_relative_to_the_base_directory')"
            x-model="file" x-bind:disabled="{{ $disabled }}" @blur="file = location" />
        <p class="col-span-full text-xs text-neutral-500 dark:text-fg-dim">
            {{ __('common.resolved_file') }}
            <code class="font-mono text-coollabs dark:text-brand-light" x-text="directory + location"></code>
        </p>
        <x-callout class="col-span-full" x-cloak x-show="repeatsBase" :title="__('common.base_directory_is_repeated')">
            {{ $fileLabel }} {{ __('common.is_relative_to_the_base_directory') }}
            <code class="rounded bg-black/10 px-1 dark:bg-white/10" x-text="directory"></code> again.
            <button type="button" class="font-medium underline" x-show="!({{ $disabled }})"
                @click="file = suggestion">{{ __('common.use') }} <span x-text="suggestion"></span></button>
        </x-callout>
        @if ($compose)
            <x-callout class="col-span-full" x-cloak x-show="composeInSubdirectory"
                :title="__('common.relative_paths_resolve_from_the_base')">
                {{ __('common.docker_compose_runs_in_the_base') }}
                <code class="rounded bg-black/10 px-1 dark:bg-white/10" x-text="directory || '/'"></code>,
                not in the directory of the Compose file. Relative paths in the file, such as a build context of
                <code class="rounded bg-black/10 px-1 dark:bg-white/10">..</code>, resolve from the base directory.
                If these paths are relative to the Compose file, set the base directory to
                <code class="rounded bg-black/10 px-1 dark:bg-white/10" x-text="directory + fileDirectory"></code>.
                <button type="button" class="font-medium underline" x-show="!({{ $disabled }})"
                    @click="useFileDirectoryAsBase()">Use <span x-text="directory + fileDirectory"></span> as base directory</button>
            </x-callout>
        @endif
    @endif
    {{ $slot }}
</div>
