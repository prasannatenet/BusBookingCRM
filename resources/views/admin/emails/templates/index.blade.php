@extends('admin.layouts.app')

@section('title', 'Email Templates')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4"><div><h1 class="h3 mb-1">Email Templates</h1><p class="text-muted mb-0">Edit the messages used for booking and payment events.</p></div><a class="btn btn-primary" href="{{ route('admin.email-templates.create') }}">Create Template</a></div>
    <div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Template</th><th>Slug</th><th>Subject</th><th>Related event</th><th>Status</th><th>Updated</th><th>Actions</th></tr></thead><tbody>
        @forelse ($templates as $template)<tr><td class="fw-semibold">{{ $template->name }}</td><td><code>{{ $template->slug }}</code></td><td>{{ $template->subject }}</td><td>{{ str_replace('_', ' ', $template->event_type) }}</td><td><span class="badge text-bg-{{ $template->is_active ? 'success' : 'secondary' }}">{{ $template->is_active ? 'Active' : 'Inactive' }}</span></td><td>{{ $template->updated_at->format('d M Y') }}</td><td><div class="d-flex flex-wrap gap-2"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.email-templates.edit', $template) }}">Edit</a><a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.email-templates.preview', $template) }}">Preview</a><form method="POST" action="{{ route('admin.email-templates.toggle', $template) }}">@csrf<button class="btn btn-sm btn-outline-secondary" type="submit">{{ $template->is_active ? 'Deactivate' : 'Activate' }}</button></form></div><form method="POST" action="{{ route('admin.email-templates.test', $template) }}" class="d-flex gap-1 mt-2">@csrf<input class="form-control form-control-sm" name="recipient_email" type="email" placeholder="Test recipient email" required><button class="btn btn-sm btn-outline-primary" type="submit">Test</button></form></td></tr>
        @empty<tr><td colspan="7" class="text-center text-muted py-4">No templates have been created.</td></tr>@endforelse
    </tbody></table></div></div>
@endsection
