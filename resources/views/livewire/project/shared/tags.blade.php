<div class="flex flex-col gap-6">
    <x-application.settings-section id="tag-assignment-section" :title="__('common.tags')"
        :helper="__('project.organize_this_resource_with_reusable_team')">
        @can('update', $resource)
            <form wire:submit="submit"
                class="grid gap-4 md:grid-cols-[minmax(0,1fr)_auto] md:items-end">
                <x-forms.input id="newTags" :label="__('project.tag_names')"
                    :helper="auth()->user()->can('create', [\App\Models\Tag::class, $resource->team()])
                        ? 'Existing tags are assigned automatically. New names create team tags.'
                        : 'Existing tags are assigned automatically. Creating a new team tag needs team-wide write access.'"
                    :placeholder="__('project.production_api_customer_a')" />
                <x-forms.button type="submit"
                    class="button-highlighted">
                    <x-reicon name="plus" class="size-3.5" />
                    {{ __('project.add_tags') }}
                </x-forms.button>
            </form>
        @else
            <x-callout type="danger" :title="__('common.insufficient_permissions_2')">
                {{ __('project.you_do_not_have_permission_to_manage') }}
            </x-callout>
        @endcan
    </x-application.settings-section>

    <x-application.settings-section id="assigned-tags-section" :title="__('project.assigned_tags')"
        :helper="__('project.tags_currently_attached_to_this_resource')" flush>
        @forelse (data_get($this->resource, 'tags', []) as $tag)
            <div wire:key="assigned-tag-{{ $tag->id }}"
                class="flex min-h-12 items-center gap-3 border-b border-neutral-200 px-4 py-2.5 last:border-b-0 dark:border-white/[0.07]">
                <div
                    class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-neutral-100 text-neutral-500 ring-1 ring-neutral-200 dark:bg-white/[0.05] dark:text-fg-dim dark:ring-white/[0.07]">
                    <x-reicon name="tags" class="size-4" />
                </div>
                <span class="min-w-0 flex-1 truncate text-sm font-medium text-black dark:text-fg">
                    {{ $tag->name }}
                </span>
                @can('update', $resource)
                    <x-forms.button isError wire:click="deleteTag('{{ $tag->id }}')" class="h-7!">
                        {{ __('common.remove') }}
                    </x-forms.button>
                @endcan
            </div>
        @empty
            <x-empty size="sm" :title="__('project.no_tags_assigned')"
                :description="__('project.add_a_tag_above_or_select')"
                icon-name="tags" />
        @endforelse
    </x-application.settings-section>

    @can('update', $resource)
        @if (count($filteredTags) > 0)
            <x-application.settings-section id="available-tags-section" :title="__('project.available_tags')"
                :helper="__('project.assign_an_existing_team_tag_with')">
                <div class="flex flex-wrap gap-2">
                    @foreach ($filteredTags as $tag)
                        <x-forms.button wire:key="available-tag-{{ $tag->id }}"
                            wire:click="addTag('{{ $tag->id }}')">
                            <x-reicon name="plus" class="size-3.5 text-coollabs dark:text-brand-light" />
                            {{ $tag->name }}
                        </x-forms.button>
                    @endforeach
                </div>
            </x-application.settings-section>
        @endif
    @endcan
</div>
