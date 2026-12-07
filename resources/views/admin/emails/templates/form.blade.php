@extends('admin.layouts.app')

@section('title', $template->exists ? 'Edit Email Template' : 'Create Email Template')

@section('content')
    <div class="d-flex justify-content-between align-items-start gap-3 mb-4"><div><h1 class="h3 mb-1">{{ $template->exists ? 'Edit Email Template' : 'Create Email Template' }}</h1><p class="text-muted mb-0">HTML is restricted to safe email elements. PHP, Blade and JavaScript are never evaluated.</p></div><a class="btn btn-outline-secondary" href="{{ route('admin.email-templates.index') }}">Cancel</a></div>
    <div class="card"><div class="card-header fw-semibold">Template details</div><div class="card-body"><form method="POST" action="{{ $template->exists ? route('admin.email-templates.update', $template) : route('admin.email-templates.store') }}" class="row g-3">@csrf @if ($template->exists) @method('PUT') @endif
        <div class="col-md-6"><label class="form-label" for="name">Template Name</label><input id="name" class="form-control" name="name" required maxlength="120" value="{{ old('name', $template->name) }}"></div>
        <div class="col-md-6"><label class="form-label" for="slug">Template Slug</label><input id="slug" class="form-control" name="slug" required maxlength="120" pattern="[A-Za-z0-9_-]+" value="{{ old('slug', $template->slug) }}"></div>
        <div class="col-md-6"><label class="form-label" for="event_type">Related Event</label><select id="event_type" class="form-select" name="event_type" required @disabled($template->exists)>@foreach ($events as $event)<option value="{{ $event }}" @selected(old('event_type', $template->event_type) === $event)>{{ str_replace('_', ' ', ucfirst($event)) }}</option>@endforeach</select>@if ($template->exists)<input type="hidden" name="event_type" value="{{ $template->event_type }}">@endif</div>
        <div class="col-md-6"><label class="form-label" for="subject">Email Subject</label><input id="subject" class="form-control" name="subject" required maxlength="255" value="{{ old('subject', $template->subject) }}"></div>
        <div class="col-12"><label class="form-label" for="heading">Email Heading</label><input id="heading" class="form-control" name="heading" required maxlength="180" value="{{ old('heading', $template->heading) }}"></div>
        <div class="col-12"><label class="form-label" for="body_html">Email Body (safe HTML)</label><textarea id="body_html" class="form-control font-monospace" name="body_html" rows="14" required>{{ old('body_html', $template->body_html) }}</textarea><div class="form-text">Allowed formatting includes paragraphs, headings, lists, emphasis, links, images, and tables. Link/image sources are restricted to safe URLs.</div></div>
        <div class="col-12"><label class="form-label" for="footer_text">Footer Text (safe HTML)</label><textarea id="footer_text" class="form-control" name="footer_text" rows="3">{{ old('footer_text', $template->footer_text) }}</textarea></div>
        <div class="col-12"><div class="form-check"><input id="is_active" class="form-check-input" name="is_active" type="checkbox" value="1" @checked(old('is_active', $template->exists ? $template->is_active : true))><label class="form-check-label" for="is_active">Active</label></div></div>
        <div class="col-12 d-flex gap-2"><button class="btn btn-primary" type="submit">{{ $template->exists ? 'Save Template' : 'Create Template' }}</button><a class="btn btn-outline-secondary" href="{{ route('admin.email-templates.index') }}">Cancel</a></div>
    </form></div></div>
    @php($availableVariables = $template->exists ? $variables : app(\App\Services\EmailTemplateService::class)->variablesForEvent(old('event_type', 'booking_confirmed')))
    <div class="card mt-4"><div class="card-header fw-semibold">Available variables</div><div class="card-body"><p class="text-muted">Use these exact placeholders in the subject, heading, body, or footer. Unknown variables are rejected.</p><div id="template-variable-list" class="d-flex flex-wrap gap-2">@foreach ($availableVariables as $variable)<code class="border rounded px-2 py-1">{{ chr(123).chr(123).$variable.chr(125).chr(125) }}</code>@endforeach</div></div></div>
    @if (! $template->exists)
        <script>
            (() => {
                const variablesByEvent = @json($variablesByEvent);
                const eventSelect = document.getElementById('event_type');
                const variableList = document.getElementById('template-variable-list');
                const renderVariables = () => {
                    variableList.replaceChildren(...(variablesByEvent[eventSelect.value] || []).map((name) => {
                        const token = document.createElement('code');
                        token.className = 'border rounded px-2 py-1';
                        token.textContent = String.fromCharCode(123, 123) + name + String.fromCharCode(125, 125);
                        return token;
                    }));
                };
                eventSelect.addEventListener('change', renderVariables);
                renderVariables();
            })();
        </script>
    @endif
@endsection
