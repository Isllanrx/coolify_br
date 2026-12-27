@props(['commit' => null])
@if ($commit)
@php
    $commitLine = null;
    if ($commit['short_sha']) {
        $shortSha = e($commit['short_sha']);
        $commitLine = '**'.__('common.commit_2').'** '.($commit['url'] ? "[{$shortSha}](".e($commit['url']).')' : $shortSha);
        if ($commit['branch']) {
            $commitLine .= ' '.__('common.on_branch', ['branch' => e($commit['branch'])]);
        }
    }
    $messageBlock = $commit['message'] ? '**'.__('common.commit_message')."**\n\n".e($commit['message']) : null;
@endphp
{!! collect([$commitLine, $messageBlock])->filter()->implode("\n\n") !!}

@endif
