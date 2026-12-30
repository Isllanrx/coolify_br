<?php

namespace App\Livewire\Project\Shared;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Validate;
use Livewire\Component;

// Refactored ✅
class Tags extends Component
{
    use AuthorizesRequests;

    public $resource = null;

    #[Validate('required|string|min:2')]
    public string $newTags;

    public $tags = [];

    public $filteredTags = [];

    public function mount()
    {
        $this->loadTags();
    }

    public function loadTags()
    {
        $this->tags = $this->resourceTags()->get();
        $this->filteredTags = $this->tags->filter(function ($tag) {
            return ! $this->resource->tags->contains($tag);
        });
    }

    public function submit()
    {
        try {
            $this->authorize('update', $this->resource);
            $this->validate();
            $tags = str($this->newTags)->trim()->explode(' ');
            $canCreateTags = auth()->user()->can('create', [Tag::class, $this->resource->team()]);
            foreach ($tags as $tag) {
                $tag = strtolower(strip_tags($tag));
                if (strlen($tag) < 2) {
                    $this->dispatch('error', __('project.invalid_tag'), __('project.tag_tag_is_invalid_min_length', ['tag' => $tag]));

                    continue;
                }
                if ($this->resource->tags()->where('name', $tag)->exists()) {
                    $this->dispatch('error', __('project.duplicate_tags'), __('project.tag_tag_already_added', ['tag' => $tag]));

                    continue;
                }
                $found = $this->resourceTags()->where('name', $tag)->first();
                if (! $found && ! $canCreateTags) {
                    $this->dispatch('error', __('project.insufficient_permissions'), __('project.tag_tag_does_not_exist_and', ['tag' => e($tag)]));

                    continue;
                }
                $found ??= Tag::create([
                    'name' => $tag,
                    'team_id' => $this->resource->team()->id,
                ]);
                $this->resource->tags()->attach($found->id);
            }
            $this->refresh();
        } catch (\Exception $e) {
            return handleError($e, $this);
        }
    }

    public function addTag(string $id)
    {
        try {
            $this->authorize('update', $this->resource);
            $tag = $this->resourceTags()->findOrFail($id);
            if ($this->resource->tags()->whereKey($tag->id)->exists()) {
                $this->dispatch('error', __('project.duplicate_tags'), __('project.tag_name_already_added', ['name' => e($tag->name)]));

                return;
            }
            $this->resource->tags()->attach($tag->id);
            $this->refresh();
            $this->dispatch('success', __('project.tag_added'));
        } catch (\Exception $e) {
            return handleError($e, $this);
        }
    }

    public function deleteTag(string $id)
    {
        try {
            $this->authorize('update', $this->resource);
            // The tag stays, also without resources. Delete it on the Tags page.
            $this->resource->tags()->detach($id);
            $this->refresh();
            $this->dispatch('success', __('project.tag_removed'));
        } catch (\Exception $e) {
            return handleError($e, $this);
        }
    }

    private function resourceTags(): Builder
    {
        return Tag::query()->where('team_id', $this->resource->team()?->id)->orderBy('name');
    }

    public function refresh()
    {
        $this->resource->refresh(); // Remove this when legacy_model_binding is false
        $this->loadTags();
        $this->reset('newTags');
    }
}
