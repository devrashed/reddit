@php
    $metrics = [
        ['label' => 'Total posts found', 'value' => $summary['received'], 'tone' => 'secondary'],
        ['label' => 'New posts imported', 'value' => $summary['imported'], 'tone' => 'success'],
        ['label' => 'Duplicate posts skipped', 'value' => $summary['duplicates'] ?? 0, 'tone' => 'warning'],
        ['label' => 'Invalid posts skipped', 'value' => $summary['ignored'], 'tone' => $summary['ignored'] > 0 ? 'danger' : 'secondary'],
    ];

    $hasFailures = ($summary['failed'] ?? 0) > 0;

    if ($hasFailures) {
        $metrics[] = ['label' => 'Failed records', 'value' => $summary['failed'], 'tone' => 'danger'];
    }
@endphp

<div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
    <div>
        <h3 class="h6 mb-1">
            <i class="bi {{ $hasFailures ? 'bi-exclamation-triangle-fill text-warning' : 'bi-check-circle-fill text-success' }} me-1" aria-hidden="true"></i>
            {{ $hasFailures ? 'Import completed with issues' : 'Import complete' }}
        </h3>
        <div class="small text-muted">
            r/{{ $summary['subreddit_name'] }} &middot;
            {{ number_format($summary['received']) }} total found &middot;
            {{ number_format($summary['imported']) }} imported
        </div>
    </div>

    <a href="{{ route('admin.reddit-posts.index', ['subreddit_id' => $summary['subreddit_id']]) }}"
       class="btn btn-sm btn-outline-secondary">
        View posts
    </a>
</div>

<div class="row g-2 mt-2">
    @foreach ($metrics as $metric)
        <div class="col-6 col-lg-3">
            <div class="border rounded p-2 h-100">
                <div class="small text-muted">{{ $metric['label'] }}</div>
                <div class="fs-5 fw-semibold text-{{ $metric['tone'] }}">{{ number_format($metric['value']) }}</div>
            </div>
        </div>
    @endforeach
</div>

<div class="small text-muted mt-2">
    Qualification: {{ number_format($summary['qualified']) }} newly qualified post(s).
</div>
