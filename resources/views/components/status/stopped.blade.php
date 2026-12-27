@props([
    'status' => 'Stopped',
    'noLoading' => false,
])
<x-status-badge :status="__('common.stopped')" type="neutral" />
